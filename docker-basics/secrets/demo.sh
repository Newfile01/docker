#!/bin/sh
# Démo : gestion des secrets avec Docker. Lancer les parties une par une pendant la présentation.

partie_1_dockerfile_bad() {
  echo "mon-token-oauth-123" > token.txt
  docker build -f Dockerfile.bad --build-arg API_TOKEN=abc123 -t demo:bad . || { echo "Échec du build"; return 1; }
  echo "--- Fuite 1 : ENV";  docker image inspect -f '{{.Config.Env}}' demo:bad
  echo "--- Fuite 2 : ARG";  docker history --no-trunc demo:bad | grep API_TOKEN
  echo "--- Le fichier semble supprimé :"; docker run --rm demo:bad ls /tmp
  echo "--- Fuite 3 : il est pourtant dans une couche"
  rm -rf x && mkdir x && docker save demo:bad -o bad.tar && tar -xf bad.tar -C x
  # Une couche est une archive tar (compressée ou non selon la version de Docker).
  # On liste chaque fichier de l'archive comme un tar, et on cherche tmp/token.txt.
  find x -type f | while read -r f; do
    if tar -tf "$f" 2>/dev/null | grep -q "tmp/token.txt"; then opt="-x"
    elif tar -tzf "$f" 2>/dev/null | grep -q "tmp/token.txt"; then opt="-xz"
    else continue; fi
    echo "TROUVÉ dans la couche : $f"
    echo "Contenu du fichier soi-disant supprimé :"
    tar ${opt}Of "$f" tmp/token.txt
  done
  echo "--- Et la couche suivante contient juste une marque de suppression (whiteout) :"
  find x -type f | while read -r f; do
    { tar -tf "$f" 2>/dev/null || tar -tzf "$f" 2>/dev/null; } | grep "\.wh\.token.txt"
  done
}

partie_2_dockerfile_good() {
  echo "mon-token-oauth-123" > token.txt
  docker build --no-cache --progress=plain -f Dockerfile.good --secret id=api_token,src=token.txt -t demo:good . || { echo "Échec du build"; return 1; }
  echo "--- Historique :"; docker history --no-trunc demo:good | grep -c oauth
  rm -rf y && mkdir y && docker save demo:good -o good.tar && tar -xf good.tar -C y
  trouve=0
  for f in $(find y -type f); do
    { tar -tf "$f" 2>/dev/null || tar -tzf "$f" 2>/dev/null; } | grep -q "token.txt" && trouve=1
    grep -aq "mon-token-oauth-123" "$f" && trouve=1
  done
  echo "Nombre de fichiers examinés : $(find y -type f | wc -l)"
  if [ "$trouve" = 0 ]; then echo "Aucune trace du secret dans l'image"; else echo "SECRET TROUVÉ"; fi
}

partie_3_compose() {
  [ -f compose.yaml ] || { echo "ERREUR : compose.yaml introuvable dans $(pwd)."; return 1; }
  mkdir -p secrets && echo "P@ssw0rd" > secrets/db_password.txt
  export API_TOKEN=mon-token-oauth-123
  docker compose up -d
  echo "--- Attente du démarrage de PostgreSQL"
  until docker compose exec db pg_isready -h db -U postgres >/dev/null 2>&1; do sleep 1; done
  echo "--- 1. Le service app lit le secret partagé :"
  docker compose logs app
  echo "--- 2. Le service backup lit le MÊME secret, sous un autre nom (pg_pass) :"
  docker compose exec backup cat /run/secrets/pg_pass
  echo "--- 3. Dans la base, la variable ne contient que le CHEMIN du fichier :"
  docker compose exec db env | grep -i password
  echo "--- 4. Postgres a bien pris le mot de passe du secret : connexion réseau avec ce mot de passe"
  docker compose exec -e PGPASSWORD="$(cat secrets/db_password.txt)" db \
    psql -h db -U postgres -tAc "select 'connexion OK avec le mot de passe du secret'"
  echo "--- 5. Et avec un mauvais mot de passe :"
  docker compose exec -e PGPASSWORD=mauvais db psql -h db -U postgres -tAc "select 1" 2>&1 | tail -1
  echo "--- 6. docker inspect ne montre pas la valeur :"
  docker inspect "$(docker compose ps -q db)" | grep -i 'P@ss' || echo "invisible avec docker inspect"
  docker compose down
}

partie_4_swarm() {
  [ -f stack.yaml ] || { echo "ERREUR : stack.yaml introuvable dans $(pwd). Copiez-le ici puis relancez."; return 1; }
  # Sur une machine qui a plusieurs cartes réseau (Play with Docker, VM),
  # Docker demande de préciser l'adresse à annoncer : on réessaie avec eth0.
  if [ "$(docker info --format '{{.Swarm.LocalNodeState}}')" != "active" ]; then
    docker swarm init 2>/dev/null || docker swarm init --advertise-addr eth0 || return 1
  fi
  # On repart de zéro si une exécution précédente a laissé des secrets
  docker stack rm demo >/dev/null 2>&1 && sleep 5
  docker secret rm db_password db_password_v2 api_token >/dev/null 2>&1
  printf "P@ssw0rd" | docker secret create db_password -
  printf "mon-token-oauth-123" | docker secret create api_token -
  docker secret ls
  echo "--- Le secret ne s'affiche jamais, même pour l'administrateur :"
  docker secret inspect db_password --format '{{.Spec.Name}} : {{.Spec.Data}}'
  docker stack deploy -c stack.yaml demo
  echo "--- Attente du démarrage des services"
  sleep 15
  docker stack services demo
  echo "--- Le service app lit le secret :"
  docker service logs demo_app
  echo "--- Dans le conteneur, le secret est en mémoire (tmpfs), jamais sur le disque :"
  docker exec "$(docker ps -q -f name=demo_backup | head -1)" sh -c 'mount | grep /run/secrets'
  echo "--- Rotation : nouveau secret, même nom de fichier dans le conteneur"
  printf "N0uveau!" | docker secret create db_password_v2 -
  docker service update --secret-rm db_password \
    --secret-add source=db_password_v2,target=db_password demo_app
  echo "--- Ancien conteneur (P@ssw0rd), puis nouveau conteneur (N0uveau!) :"
  docker service logs demo_app
}

nettoyage() {
  docker stack rm demo; sleep 5; docker swarm leave --force
  docker secret rm db_password db_password_v2 api_token 2>/dev/null
  docker rmi demo:bad demo:good 2>/dev/null
  rm -rf x y bad.tar good.tar token.txt secrets
}

case "$1" in
  partie_1_dockerfile_bad|partie_2_dockerfile_good|partie_3_compose|partie_4_swarm|nettoyage) "$1" ;;
  *) echo "Usage : ./demo.sh partie_1_dockerfile_bad | partie_2_dockerfile_good | partie_3_compose | partie_4_swarm | nettoyage" ;;
esac

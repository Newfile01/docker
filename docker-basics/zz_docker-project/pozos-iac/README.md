# 🐋PoC - POZOS Docker

Projet ayant vocation à mettre en évidence la maîtrise des compétences suivantes :
- Dockerfile
- Compose.yml
- Gestion des registres
- Gestion des conteneurs
- Docker networks
- Docker volumes

## Production à fournir

- Dockerfile API
- Dockerfile WEB
- IaC - docker-compose.yml - API + Website
- IaC - registre docker pour conservation des Dockerfiles (docker registry + joxit)

---

## Architecture

```bash
index.php → API:5000 → fichier .json → WEB (localhost:8080)
```

## Repository
```text
📂 pozos-iac-nmorel/
    ├── README.md
    ├── pozos-iac.yml
    ├── api
    │   ├── Dockerfile
    │   ├── data
    │   ├── requirements.txt
    │   ├── student_age.json
    │   ├── student_age.py
    │   └── student_age.py.old
    ├── registry
    │   ├── config
    │   ├── data
    │   ├── registry
    │   └── registry-iac.yml
    └── web
        ├── Dockerfile
        ├── dockerfile.php
        └── index.php
```

---

# Commandes à exécuter
## Exécution & tests Dockerfiles
> [!IMPORTANT]
> 
> Bien penser à ajouter le réseau des conteneurs lorsqu'ils sont lancés manuellement ainsi que le mappage de port.
> - API : Besoin d'accéder au volume
> - WEBAPP : Besoin des identifiants de connexion, manuellement, ils sont transmis à travers .env (non versionné)

`📂api/`
```bash
docker build -t localhost:5001/api:v1 .
```

`📂web/`
```bash
docker build \
  --build-arg USERNAME=toto \
  --build-arg PASSWORD=python \
  -t localhost:5001/webapp:v1 .
```

Ou directement depuis la racine

```bash
##### METHODE BUILD MANUEL 1 ####
docker buildx build \
  --no-cache \
  --progress=plain \
  --load \
  -t localhost:5001/api:v1 \
  ./api

docker buildx build \
  --no-cache \
  --progress=plain \
  --load \
  --build-arg USERNAME=toto \
  --build-arg PASSWORD=python \
  -t localhost:5001/webapp:v1 ./web

# OU depuis le compose

##### METHODE BUILD MANUEL 2 ####
docker compose -f pozos-iac.yml build \
  --no-cache \
  --progress=plain \
  api_pozos

docker compose -f pozos-iac.yml build \
  --no-cache \
  --progress=plain \
  webapp_pozos

##### EXECUTION ####
docker networks create pozos_network -d bridge

docker run --rm -d \
  --network pozos_network \
  -p 5000:5000 \
  -v ./api:/data \
  --name api_pozos \
  localhost:5001/api:latest

docker run --rm -d \
  --network pozos_network \
  -p 8080:80 \
  --env-file .env \
  --name webapp \
  localhost:5001/webapp:latest

##### TESTS ####
curl -u toto:python -X GET http://localhost:5000/pozos/api/v1.0/get_student_ages
# {
#   "student_ages": [
#     {
#       "age": "13",
#       "name": "bob"
#     },
#     {
#       "age": "12",
#       "name": "alice"
#     }
# }
```

## Compose.yaml
> [!NOTE]
> Se positionner dans le dossier principal (celui du README.md)

→ Tout gérer avec IaC
  + Versionnement
  + Automatisation du build
```bash
docker compose -f pozos-iac.yml build
docker compose -f pozos-iac.yml up -d
docker compose -f pozos-iac.yml down
```

---

# Modifications fonctionnelles apportées
→ Version image API : 9.11-slim → python:3.12.16-slim (la plus récente actuellement)  
    ***_Note_** : image basée sur Debian  
→ Suivi des recommandations pour LABELs OCI (Open Container Initiative)  
→ Création IaC registry à partir de Compozerise + ajout gestion des secrets  
    ***_Note_** : Proxy à rajouter si l'on souhaite utiliser HTTPS pour une exploitation hébergée sur serveur, BasicAuth ne fait que encoder en Base64 le mdp (réversible)  
```bash
sudo apt install -y apache2-utils
htpasswd -Bbn monuser 'monpassword' > '.htpasswd'
sed -i 's/\$2y\$/\$2a\$/' '.htpasswd'
chmod 600 '.htpasswd'
```

---

# Améliorations possibles

- Ajouter des stages de tests dans les Dockerfiles

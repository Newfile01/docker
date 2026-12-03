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
→ Version image API : `9.11-slim` → `python:3.12.16-slim` (la plus récente actuellement)  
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

# Elements notables de fonctionnement de ce PoC

> `📂web/` :  
> - `Dockerfile` prévu pour l'usage avec le docker-compose `pozos-iac.yaml` tandis que `Dockerfile.manuel` prévu pour un usage standalone, à lancer manuellement avec le `Dockerfile` de `📂api/` → Met en évidence l'utilisation des `ARG` et `ENV` dans un conteneur unique (et les failles engendrées)
> - `dockerfile.php` = version de `index.php` initiale, améliorée pour avoir un PoC final plus propre
  
> `📂api/` :
> - `Dockerfile` multistage construit dans le but d'optimiser la taille de l'image finale (266MB seulement, ce qui limite nécessairement la surface d'attaque). À relever notamment, le passage par un environnement virtuel et la récupération de ses binaires associés dans le stage final. Ceci permettant de s'affranchir des éléments inutiles. La variable `$PATH` est modifiée afin d'ajouter la visibilité des binaires du `venv` dans le conteneur, pour l'exploitation de l'API.
  
> `📂registry/` :  
> - `registry-iac.yml` créé à partir des commandes unitaires de création de conteneur (partie `docker regiistry` + partie `joxit/docker-registry-webui`) et du site [ composerize](https://www.composerize.com/). Le tout réajusté sur les bons networks, volumes et variables d'environnements.
> - `.htpasswd` + `📂config/config.yml` pour l'intégration de la gestion des secrets (fichiers versionnés ici uniquement pour l'exemple, à ne pas reproduire en production)
> - Montage de 2 bind volumes pour pouvoir gérer les fichiers config et data en local en cas d'arrêt/redémarrage du conteneur ou simplement d'exportation.
  
> `📂pozos-iac/` :
> - `.env` ajouté pour la partie gestion de la connexion à l'API (uniquement pour le PoC, non versionné dans d'autres cas). Idem, passage par l'emploi de `secrets`plutôt que de `ENV` ou `ARG` ou encore d'intégration directe dans le docker-compose.

---

# Améliorations possibles
- Ajouter des stages de tests dans les Dockerfiles
- Sécurisation des HEADER HTTP (POST uniquement), et/ou usage HTTPS
- Volumes registry externalisés
- Vault à utiliser pour les secrets

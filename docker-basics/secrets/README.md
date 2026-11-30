# Gestion des secrets avec Docker

📂 Contenu du dossier :
0) Apparté sur les `.gitignore` et `.dockerignore`

3 parties mises en évidence au travers d'un script `demo.sh`
1) Dockerfile (`.bad` et `.good`)
2) compose.yaml
3) stack.yaml


## #1 - Fuites Dockerfile

→ Ne pas versionner toute information sensible en clair ou dans un fichier externe. On exclu donc de l'historisation (.gitignore) et du build (.dockerignore) les fichiers à ne pas prendre en compte.

→ Ne pas entrer en clair des valeurs sensibles dans les variables d'environnement du Dockerfile ou dans ses arguments. À la construction leurs valeurs se retrouveront avec `docker inspect`et `docker history`

Dans 🐳Docker il faut aussi bien comprendre qu'un Dockerfile est la recette permettant de construire une image couche par couche et que chacune d'entre-elle reprend les informations de la précédentes pour se construire. Ceci implique notamment que toute information contenue dans l'une d'entre elle se répercuteras sur les suivante et qu'elle sera, en outre, sauvegardée dans la **cache** Docker.
→ Possibilité de retrouver des informations sensibles si on gère mal l'apport des données confidentielles
⚠️ Une image conserve les données de construction

**→ Explications du script `demo.sh`- partie (1)** : [Fuite secrets Dockerfiles](./Dockerfiles.md)

---

## #2 - Fuites Compose.yaml

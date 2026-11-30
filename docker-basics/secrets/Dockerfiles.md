# PARTIE 1. 🐳Fuites de secrets dans un Dockerfiles

`Dockerfile.bad`
```
ARG API_TOKEN
ENV DB_PASSWORD=SuperSecret123
COPY token.txt /tmp/token.txt
RUN cat /tmp/token.txt > /dev/null && rm /tmp/token.txt
```

- `ARG API_TOKEN` : argument de build. Sa valeur peut apparaître dans l'historique du build, notamment avec cette méthode de construction.
    
- `ENV DB_PASSWORD=...` : variable d'environnement persistante dans la configuration de l'image. Elle est visible avec `docker image inspect`.
    
- `COPY token.txt` : le fichier est ajouté à une couche de l'image.
    
- `RUN ... rm` : le fichier est supprimé du système de fichiers final, mais sa copie reste présente dans la couche créée par `COPY`.
    
> [!WARNING]
> `docker run --rm demo:bad ls /tmp` lance un conteneur temporaire et affiche le contenu de `/tmp`. `--rm` supprime le conteneur après son arrêt, pas le fichier dans l'image.

### **2. Récupération et extraction des couches**

```
rm -rf x && mkdir x && docker save demo:bad -o bad.tar && tar -xf bad.tar -C x
```

- `docker save demo:bad -o bad.tar` : exporte l'image et ses couches dans une archive.
    
- `tar -xf bad.tar -C x` : extrait l'archive dans le dossier `x`.
    
- `-C x` : indique le répertoire de destination.
    

On inspecte ensuite les fichiers extraits, notamment les archives de couches.

### **3. Différence entre** `tar -tf` **et** `tar -tzf`

```
tar -tf "$f"
```

- `-t` : liste le contenu de l'archive.
    
- `-f "$f"` : indique le fichier archive à lire.
    

Cette commande liste les fichiers d'une archive tar classique.

```
tar -tzf "$f"
```

- `-z` : indique que l'archive est compressée avec gzip.
    
- `-t` : liste son contenu.
    
- `-f "$f"` : indique l'archive.
    

Donc :

|Commande|Type d'archive|
|---|---|
|`tar -tf`|Archive tar non compressée|
|`tar -tzf`|Archive tar compressée avec gzip|

Dans ton script, on essaie d'abord le format tar classique, puis le format gzip si nécessaire.

La condition :

```
if tar -tf "$f" 2>/dev/null | grep -q "tmp/token.txt"; then
    opt="-x"
elif tar -tzf "$f" 2>/dev/null | grep -q "tmp/token.txt"; then
    opt="-xz"
else
    continue
fi
```

signifie :

- Si le fichier `tmp/token.txt` est listé dans une archive tar classique, on choisit `-x`.
    
- Sinon, si le fichier est listé dans une archive gzip, on choisit `-xz`.
    
- Sinon, on passe au fichier suivant.
    

`2>/dev/null` masque les messages d'erreur de `tar`, notamment lorsqu'on essaie de lire un fichier qui n'est pas une archive.

`grep -q` recherche le nom du fichier sans afficher le résultat : il renvoie simplement un code de succès ou d'échec.

### **4. Afficher le contenu du fichier trouvé**

```
tar ${opt}Of "$f" tmp/token.txt
```

Si `opt="-x"`, cela revient à :
```
tar -xOf "$f" tmp/token.txt
```

Si `opt="-xz"`, cela revient à :

```
tar -xzOf "$f" tmp/token.txt
```

Les options :

- `-x` : extrait un fichier de l'archive.
    
- `-z` : décompresse avec gzip.
    
- `-O` : écrit le contenu extrait sur la sortie standard (terminal), au lieu de créer un fichier sur le disque.
    
- `-f "$f"` : indique l'archive à lire.
    

Ainsi, le script affiche directement le contenu de `tmp/token.txt` retrouvé dans une couche.

### **5. La marque de suppression (whiteout)**

```
find x -type f | while read -r f; do
  { tar -tf "$f" 2>/dev/null || tar -tzf "$f" 2>/dev/null; } | grep "\.wh\.token.txt"
done
```

Cette partie recherche un fichier dont le nom contient :

```
.wh.token.txt
```

Dans le système de couches Docker, un fichier whiteout indique qu'un fichier présent dans une couche inférieure doit être considéré comme supprimé dans le système de fichiers final.

Le fichier original reste donc dans sa couche historique, tandis que la couche suivante contient une marque de suppression.

**Conclusion :** Le fichier est supprimé de l'image finale, mais pas de l'historique de ses couches. C'est pourquoi il ne faut pas copier de secrets dans une image Docker, même si on les supprime ensuite avec `RUN rm`.

---

# PARTIE 2. Démonstration : utilisation sécurisée d'un secret avec BuildKit

Le Dockerfile `Dockerfile.good` utilise un secret temporaire lors de la construction de l'image, grâce à la fonctionnalité `--mount=type=secret` de BuildKit.

#### 1. Création du fichier contenant le secret

```bash
echo "mon-token-oauth-123" > token.txt
````

Crée un fichier `token.txt` contenant un token OAuth fictif. Ce fichier sera transmis au processus de build, sans être ajouté directement à l'image.

#### **2. Construction de l'image**

```
docker build --no-cache --progress=plain -f Dockerfile.good --secret id=api_token,src=token.txt -t demo:good . || { echo "Échec du build"; return 1; }
```

- `--no-cache` : désactive l'utilisation du cache de build afin de forcer l'exécution des instructions.
    
- `--progress=plain` : affiche les étapes du build sous forme de texte détaillé.
    
- `-f Dockerfile.good` : indique le Dockerfile à utiliser.
    
- `--secret id=api_token,src=token.txt` : transmet le fichier `token.txt` comme secret nommé `api_token`.
    
- `-t demo:good` : attribue le tag `demo:good` à l'image construite.
    
- `.` : indique le contexte de build, ici le répertoire courant.
    
- `|| { ...; return 1; }` : en cas d'échec du build, affiche un message et interrompt la fonction ou le script appelant.
    

#### **3. Vérification de l'historique de l'image**

```
echo "--- Historique :"
docker history --no-trunc demo:good | grep -c oauth
```

- `docker history --no-trunc demo:good` : affiche l'historique complet des instructions ayant contribué à l'image.
    
- `grep -c oauth` : compte les lignes contenant le texte `oauth`.
    

Le résultat attendu est `0`, ce qui indique que le token n'apparaît pas dans l'historique de l'image.

#### **4. Export et extraction de l'image**

```
rm -rf y && mkdir y && docker save demo:good -o good.tar && tar -xf good.tar -C y
```

- `rm -rf y && mkdir y` : supprime l'ancien dossier d'analyse, puis en crée un nouveau.
    
- `docker save demo:good -o good.tar` : exporte l'image et ses couches dans une archive.
    
- `tar -xf good.tar -C y` : extrait l'archive dans le dossier `y`.
    

Cette étape permet d'inspecter directement les fichiers présents dans les couches de l'image exportée.

#### **5. Recherche du secret dans les couches**

```
trouve=0
for f in $(find y -type f); do
  { tar -tf "$f" 2>/dev/null || tar -tzf "$f" 2>/dev/null; } | grep -q "token.txt" && trouve=1
  grep -aq "mon-token-oauth-123" "$f" && trouve=1
done
```

- `trouve=0` : initialise une variable indiquant si une trace du secret a été détectée.
    
- `find y -type f` : recherche les fichiers extraits de l'image.
    
- `for f in ...` : parcourt les fichiers trouvés.
    
- `tar -tf "$f"` : tente de lister le contenu du fichier comme une archive tar non compressée.
    
- `tar -tzf "$f"` : tente de lister le contenu comme une archive tar compressée avec gzip.
    
- `grep -q "token.txt"` : recherche un fichier dont le nom contient `token.txt` dans les archives.
    
- `grep -aq "mon-token-oauth-123" "$f"` : recherche directement la chaîne du secret dans les fichiers binaires ou textuels.
    
- `&& trouve=1` : indique qu'une trace du secret a été détectée.
    

L'objectif est de vérifier que le secret n'est ni présent dans les fichiers des couches, ni incorporé dans les archives de l'image.

#### **6. Affichage du résultat**

```
echo "Nombre de fichiers examinés : $(find y -type f | wc -l)"
if [ "$trouve" = 0 ]; then
  echo "Aucune trace du secret dans l'image"
else
  echo "SECRET TROUVÉ"
fi
```

- `find y -type f | wc -l` : compte le nombre de fichiers examinés.
    
- `if [ "$trouve" = 0 ]` : vérifie si aucune trace du secret n'a été détectée.
    
- Si aucune trace n'est trouvée, le script affiche `Aucune trace du secret dans l'image`.
    
- Sinon, il affiche `SECRET TROUVÉ`.
    

### **3. Fonctionnement du Dockerfile sécurisé**

```
FROM alpine
RUN --mount=type=secret,id=api_token \
    TOKEN=$(cat /run/secrets/api_token) && \
    echo "token lu pendant le build, longueur : ${#TOKEN}"
```

- `FROM alpine` : utilise l'image Alpine comme base.
    
- `RUN --mount=type=secret,id=api_token` : monte temporairement le secret nommé `api_token` pendant l'exécution de l'instruction `RUN`.
    
- `/run/secrets/api_token` : chemin temporaire où le secret est accessible pendant le build.
    
- `TOKEN=$(cat /run/secrets/api_token)` : lit le secret et le stocke dans une variable shell.
    
- `${#TOKEN}` : affiche la longueur du token sans afficher sa valeur.
    

Le secret est disponible uniquement pendant l'exécution de cette instruction `RUN`. Il n'est pas ajouté automatiquement à l'image finale, à ses variables d'environnement ou à son historique.

> [!IMPORTANT]
> **Conclusion :** Contrairement à `ARG`, `ENV` ou à une copie suivie d'une suppression, les secrets BuildKit permettent de transmettre des données sensibles au processus de build sans les incorporer dans les couches de l'image. Le secret doit toutefois être utilisé avec précaution : une commande qui l'écrit explicitement dans un fichier, dans les logs ou dans une variable persistante pourrait toujours provoquer une fuite.
> 
> En d'autres termes, **BuildKit** sert donc à monter temporairement, lors d'une commande durant le build, un fichier temporaire dans lequel se trouverait des données sensibles. Ce fichier disparaîtrait avec le processus qui aura servi à la commande en question et le montage est retiré pour la suite.
> 
> → On expose un secret pendant le build uniquement pendant la durée d'une commande.
> 
> ⚠️ Attention à ne pas faire AFFICHER ou ENREGISTRER ces valeurs pendant le build, sinon elles seront à novueau accessible vial les logs, inspect, ou le cache

# Testes de vulnérabilités avec Snyk

> Outils permettant de tester :
> - Dépendances de code
> - Dockerfile
> - Image docker buildée

C'est un outils qui permet de réaliser gratuitement 100 scans/mois grâce à un outils en ligne de commandes.
Il s'intègre donc très bien à un pipeline CI/CD pour éviter d'avoir à corriger des vulnérabilités après le déploiement.

Site officiel : [Snyk - Welcome](https://snyk.io/fr/)
Intégrations possibles : [Snyk - integrations](https://snyk.io/fr/integrations/)
Langages supportés : [Snyk - Supported Languages](https://docs.snyk.io/supported-languages/supported-languages-package-managers-and-frameworks)

_Prérequis_ :
- S'enregitrer sur snyk.io
- Récupérer son Token Snyk
- Eventuellement télécharger l'image & suivre les instructions [snyk docker-image](https://hub.docker.com/r/snyk/snyk)
- Ou [snyk CLI](https://hub.docker.com/hardened-images/catalog/dhi/snyk) qui inclus un MCP pour l'assitstance agentique par IA


# Exemple

Sources : [Simple Webapp with Docker](https://github.com/eazytrainingfr/simple-webapp-docker)

```bash
git clone https://github.com/eazytrainingfr/simple-webapp-docker.git
cd simple-webapp-docker/
cd app/

# Préparer l'environnement de test (sans installer la CLI)
# Maintenir son TOKEN à jour
export SNYK_TOKEN="9d7b61d9-d71f-496f-9469-49a92210c6ce"
docker pull snyk/snyk:python-3.7
docker pull snyk/snyk:docker
docker build -t simple-webapp .

## TESTER IMMEDIATEMENT DANS SON TERMINAL
# Test applicatif Python
docker run --rm -it \
  --env SNYK_TOKEN \
  -v ${PWD}:/app \
  snyk/snyk:python-3.7


# Test Dockerfile
docker run --rm -it \
  -e SNYK_TOKEN="${SNYK_TOKEN}" \
  -v /var/run/docker.sock:/var/run/docker.sock \
  -v "${PWD}:/app" \
  snyk/snyk:docker \
  snyk container test simple-webapp --file=/app/Dockerfile
```

Fixer des vulnérabilités : [Snyk Fix](https://docs.snyk.io/snyk-cli/fix-vulnerabilities-from-the-cli/automatic-remediation-with-snyk-fix#enabling-snyk-fix)


# SNYK CLI

```bash
snyk --help
CLI help
  Snyk CLI scans and monitors your projects for security vulnerabilities and license issues.

  For more information visit the Snyk website https://snyk.io

  For details see the CLI documentation https://docs.snyk.io/features/snyk-cli

How to get started
  1. Authenticate by running snyk auth.
  2. Test your local project with snyk test.
  3. Get alerted for new vulnerabilities with snyk monitor.

Available commands
  To learn more about each Snyk CLI command, use the --help option, for example, snyk auth --help.

  Note: The help on the docs site is the same as the --help in the CLI.

  snyk auth
    Authenticate Snyk CLI with a Snyk account.

  snyk test
    Test a project for open-source vulnerabilities and license issues.

    Note: Use snyk test --unmanaged to scan all files for known open-source dependencies (C/C++
    only).

  snyk monitor
    Snapshot and continuously monitor a project for open-source vulnerabilities and license issues.

  snyk container
    These commands test and continuously monitor container images for vulnerabilities and generate an
    SBOM for a container image.

  snyk iac
    These commands find and report security issues in Infrastructure as Code files; detect, track,
    and alert on infrastructure drift and unmanaged resources; and create a .driftigore file.

  snyk code
    The snyk code test command finds security issues using Static Code Analysis.

  snyk sbom
    Generate or test an SBOM document in ecosystems supported by Snyk.

  snyk log4shell
    Find Log4Shell vulnerability.

  snyk config
    Manage Snyk CLI configuration.

  snyk policy
    Display the .snyk policy for a package.

  snyk ignore
    Modify the .snyk policy to ignore stated issues.

Debug
  Use -d option to output the debug logs.

Configure the Snyk CLI
  You can use environment variables to configure the Snyk CLI and also set variables to configure the
  Snyk CLI to connect with the Snyk API. See Configure the Snyk CLI 
  https://docs.snyk.io/features/snyk-cli/configure-the-snyk-cli
```

## Exemples

🐍 - **Tester du code Python à l'intérieur du conteneur Snyk:Python**
```bash
docker run --rm -it \
  --env SNYK_TOKEN \
  -v ${PWD}:/app \
  --entrypoint sh \
  snyk/snyk:python-3.7

# Dans le conteneur ↓↓
snyk code test --file=app.py

Testing /app ...

Open Issues

 ✗ [LOW] Hardcoded Secret
   Path: test/service-tests/service-utils/knex.service-spec.ts, line 72
   Info: Avoid hardcoding values that are meant to be secret. Found a hardcoded string used in here.

 ✗ [LOW] Hardcoded Secret
   Path: test/service-tests/service-utils/knex.service-spec.ts, line 76
   Info: Avoid hardcoding values that are meant to be secret. Found a hardcoded string used in here.

 ✗ [MEDIUM] Cleartext Transmission of Sensitive Information
   Path: src/main.ts, line 58
   Info: http.createServer uses HTTP which is an insecure protocol and should not be used in code due to cleartext transmission of information. Data in cleartext in a communication channel can be sniffed by unauthorized actors. Consider using the https module instead.

 ✗ [MEDIUM] Cleartext Transmission of Sensitive Information
   Path: src/main.ts, line 59
   Info: http.createServer uses HTTP which is an insecure protocol and should not be used in code due to cleartext transmission of information. Data in cleartext in a communication channel can be sniffed by unauthorized actors. Consider using the https module instead.

 ✗ [HIGH] Hardcoded Secret
   Path: scripts/db/migrations/20230811153738_add_generated_grouping_columns_to_collections_table.ts, line 4
   Info: Avoid hardcoding values that are meant to be secret. Found a hardcoded string used in here.


╭──────────────────────────────────────────────────────────────╮
│ Test Summary                                                 │
│                                                              │
│   Organization:      bf55534d-63e2-4cb6-aa25-0ff4a4bf5143    │
│   Test type:         Static code analysis                    │
│   Project path:      /app                                    │
│                                                              │
│   Total issues:   5                                          │
│   Ignored issues: 1 [ 0 HIGH  1 MEDIUM  0 LOW ]              │
│   Open issues:    4 [ 1 HIGH  1 MEDIUM  2 LOW ]              │
╰──────────────────────────────────────────────────────────────╯

💡 Tip

To view ignored issues, use the --include-ignores option. To view ignored issues only, use the --only-ignores option
```

🐳 - **Tester un Dockerfile ou une image à l'intérieur d'un conteneur Snyk:Docker**
```bash
docker run --rm -it \
  -e SNYK_TOKEN="${SNYK_TOKEN}" \
  -v /var/run/docker.sock:/var/run/docker.sock \
  -v "${PWD}:/app" \
  --entrypoint sh \
  snyk/snyk:docker
  

# Dans le conteneur ↓↓
snyk container test simple-webapp --file=/app/Dockerfile

...
[Liste des vulnérabilités]
...

Organization:      newfile01
Package manager:   deb
Target file:       /app/Dockerfile
Project name:      docker-image|simple-webapp
Docker image:      simple-webapp
Platform:          linux/amd64
Target OS:         Ubuntu 18.04.6 LTS
Base image:        ubuntu:18.04
Licenses:          enabled

Tested 225 dependencies for known issues, found 294 issues.

Base Image    Vulnerabilities  Severity
ubuntu:18.04  91               0 critical, 2 high, 69 medium, 20 low

Recommendations for base image upgrade:

Major upgrades
Base Image    Vulnerabilities  Severity
ubuntu:25.10  6                0 critical, 0 high, 5 medium, 1 low


-------------------------------------------------------

Testing simple-webapp...

Tested 6 dependencies for known issues, found 17 issues.


Issues to fix by upgrading dependencies:

  Upgrade flask@1.1.4 to flask@3.1.3 to fix
  ✗ Use of Cache Containing Sensitive Information [Low Severity][https://security.snyk.io/vuln/SNYK-PYTHON-FLASK-15322678] in flask@1.1.4
    introduced by flask@1.1.4
  ✗ Information Exposure [High Severity][https://security.snyk.io/vuln/SNYK-PYTHON-FLASK-5490129] in flask@1.1.4
    introduced by flask@1.1.4

  Pin jinja2@2.11.3 to jinja2@3.1.6 to fix
  ✗ Cross-site Scripting (XSS) [Medium Severity][https://security.snyk.io/vuln/SNYK-PYTHON-JINJA2-6150717] in jinja2@2.11.3
    introduced by flask@1.1.4 > jinja2@2.11.3
  ✗ Cross-site Scripting (XSS) [Medium Severity][https://security.snyk.io/vuln/SNYK-PYTHON-JINJA2-6809379] in jinja2@2.11.3
    introduced by flask@1.1.4 > jinja2@2.11.3
  ✗ Template Injection [Medium Severity][https://security.snyk.io/vuln/SNYK-PYTHON-JINJA2-8548181] in jinja2@2.11.3
    introduced by flask@1.1.4 > jinja2@2.11.3
  ✗ Improper Neutralization [Medium Severity][https://security.snyk.io/vuln/SNYK-PYTHON-JINJA2-8548987] in jinja2@2.11.3
    introduced by flask@1.1.4 > jinja2@2.11.3
  ✗ Template Injection [Medium Severity][https://security.snyk.io/vuln/SNYK-PYTHON-JINJA2-9292516] in jinja2@2.11.3
    introduced by flask@1.1.4 > jinja2@2.11.3

  Pin werkzeug@1.0.1 to werkzeug@3.1.9 to fix
  ✗ Access Restriction Bypass [Low Severity][https://security.snyk.io/vuln/SNYK-PYTHON-WERKZEUG-3319935] in werkzeug@1.0.1
    introduced by flask@1.1.4 > werkzeug@1.0.1
  ✗ Improper Handling of Windows Device Names [Medium Severity][https://security.snyk.io/vuln/SNYK-PYTHON-WERKZEUG-14151620] in werkzeug@1.0.1
    introduced by flask@1.1.4 > werkzeug@1.0.1
  ✗ Improper Handling of Windows Device Names [Medium Severity][https://security.snyk.io/vuln/SNYK-PYTHON-WERKZEUG-14908843] in werkzeug@1.0.1
    introduced by flask@1.1.4 > werkzeug@1.0.1
  ✗ Improper Handling of Windows Device Names [Medium Severity][https://security.snyk.io/vuln/SNYK-PYTHON-WERKZEUG-15322677] in werkzeug@1.0.1
    introduced by flask@1.1.4 > werkzeug@1.0.1
  ✗ Improper Handling of Windows Device Names [Medium Severity][https://security.snyk.io/vuln/SNYK-PYTHON-WERKZEUG-20305246] in werkzeug@1.0.1
    introduced by flask@1.1.4 > werkzeug@1.0.1
  ✗ Inefficient Algorithmic Complexity [Medium Severity][https://security.snyk.io/vuln/SNYK-PYTHON-WERKZEUG-6035177] in werkzeug@1.0.1
    introduced by flask@1.1.4 > werkzeug@1.0.1
  ✗ Directory Traversal [Medium Severity][https://security.snyk.io/vuln/SNYK-PYTHON-WERKZEUG-8309091] in werkzeug@1.0.1
    introduced by flask@1.1.4 > werkzeug@1.0.1
  ✗ Allocation of Resources Without Limits or Throttling [Medium Severity][https://security.snyk.io/vuln/SNYK-PYTHON-WERKZEUG-8309092] in werkzeug@1.0.1
    introduced by flask@1.1.4 > werkzeug@1.0.1
  ✗ Denial of Service (DoS) [High Severity][https://security.snyk.io/vuln/SNYK-PYTHON-WERKZEUG-3319936] in werkzeug@1.0.1
    introduced by flask@1.1.4 > werkzeug@1.0.1
  ✗ Remote Code Execution (RCE) [High Severity][https://security.snyk.io/vuln/SNYK-PYTHON-WERKZEUG-6808933] in werkzeug@1.0.1
    introduced by flask@1.1.4 > werkzeug@1.0.1



Organization:      newfile01
Package manager:   pip
Target file:       /opt/requirements.txt
Project name:      /opt/requirements.txt
Docker image:      simple-webapp
Licenses:          enabled


Tested 2 projects, 2 contained vulnerable paths.
```
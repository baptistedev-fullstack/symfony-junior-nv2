#!/usr/bin/env bash
# Usage : bash tests/verifier-postgresql.sh <adresse du site>
#
# Vérifie, sur un site branché sur PostgreSQL et rempli par les fixtures, la liste de tâches de bout en bout
# avec un vrai client HTTP : tri français, ajout avec et sans Turbo, refus des requêtes forgées, saisies
# invalides et fichiers de l'importmap avec leur empreinte. Les tests PHPUnit couvrent le détail ;
# ce script garde le site réellement servi, avec sa vraie base.
#
# Chaque contrôle est affiché. Le premier écart arrête le script (code 1) avec la valeur
# attendue et la valeur reçue. Un échec de curl (site injoignable, délai dépassé) est aussi
# un échec : le script ne peut pas réussir sans réponse.
#
# Il suppose les 12 tâches des fixtures (voir App\DataFixtures\AppFixtures). Il ajoute deux tâches de contrôle
# et les supprime avant de finir, même après un échec : la base retrouve ses 12 tâches.
# Compatible bash 3.2 (macOS) et Ubuntu 24.04. Demande curl 7.71 ou plus (--retry-all-errors) et openssl.
set -u

site="${1:?Usage : bash tests/verifier-postgresql.sh http://localhost:8080}"
site="${site%/}"

# Les 12 titres des fixtures, dans l'ordre de la collation française : « Épinards » entre « Envoyer » et « Lire »,
# « Œufs » entre « Lire » et « Planifier ».
ordre_attendu='Acheter du pain|Appeler le dentiste|Arroser les plantes|Envoyer la facture|Épinards|Lire un chapitre|Œufs|Planifier les vacances|Préparer la réunion|Ranger le bureau|Réserver le train|Sortir les poubelles'

titre_sans_turbo='Contrôle sans Turbo'
titre_avec_turbo='Contrôle avec Turbo'

dossier="$(mktemp -d)" || { echo "ÉCHEC : mktemp a échoué." >&2; exit 1; }

echec() {
  echo "ÉCHEC : $1" >&2
  shift
  for ligne in "$@"; do
    echo "  $ligne" >&2
  done
  exit 1
}

# Supprime les tâches de contrôle qui resteraient après un échec en cours de route.
# Le code de sortie du script reste celui de l'échec : cette fonction ne le change pas.
nettoyer() {
  for titre in "$titre_sans_turbo" "$titre_avec_turbo"; do
    for id in $(curl --silent --max-time 10 "$site/" | identifiants_de "$titre"); do
      curl --silent --max-time 10 -o /dev/null --request POST --header "Origin: $site" \
        --data-raw "_csrf_token=csrf-token" "$site/taches/$id/supprimer"
    done
  done
  rm -rf "$dossier"
}
trap nettoyer EXIT

# Lit une page sur l'entrée standard : un titre par ligne, précédé de l'identifiant (« 12<tab>Titre »).
titres_de_la_page() {
  sed -n 's/.*id="toggle-\([0-9]*\)" class="toggle"[^>]*>\(.*\)<\/button>.*/\1	\2/p'
}

# Lit une page sur l'entrée standard : les identifiants des tâches qui portent exactement ce titre.
identifiants_de() {
  titres_de_la_page | awk -F '\t' -v titre="$1" '$2 == titre { print $1 }'
}

# Le site doit répondre avant le premier contrôle.
curl --silent --show-error --retry 10 --retry-delay 2 --retry-all-errors --max-time 10 -o /dev/null "$site/" \
  || { echo "ÉCHEC : $site/ ne répond pas." >&2; exit 1; }

# requete <fichier du corps> <options de curl...> -> écrit le statut dans $statut et les en-têtes dans $dossier/entetes.
# curl ne suit pas les redirections : on contrôle chaque réponse telle quelle. --path-as-is garde les % de l'adresse.
requete() {
  corps="$1"
  shift
  statut="$(curl --silent --show-error --max-time 10 --path-as-is -D "$dossier/entetes" -o "$corps" -w '%{http_code}' "$@")" \
    || echec "curl a échoué (code $?) pour : $*"
}

# Valeur d'un en-tête de la dernière réponse, sans retour chariot.
entete() {
  grep -i "^$1:" "$dossier/entetes" | head -n 1 | sed "s/^[^:]*: *//" | tr -d '\r'
}

verifier_statut() {
  etiquette="$1"
  chemin="$2"
  attendu="$3"
  shift 3
  requete "$dossier/corps" "$@" "$site$chemin"
  [ "$statut" = "$attendu" ] \
    || echec "$etiquette ($chemin)" "attendu : statut $attendu" "reçu    : statut $statut"
  echo "OK : $etiquette ($chemin) -> $statut"
}

# Nombre de tâches affichées sur l'accueil.
compter_taches() {
  requete "$dossier/accueil" "$site/"
  [ "$statut" = "200" ] || echec "accueil" "attendu : statut 200" "reçu    : statut $statut"
  titres_de_la_page < "$dossier/accueil" | wc -l | tr -d ' '
}

verifier_nombre() {
  etiquette="$1"
  attendu="$2"
  recu="$(compter_taches)"
  [ "$recu" = "$attendu" ] \
    || echec "$etiquette" "attendu : $attendu tâches" "reçu    : $recu tâches"
  echo "OK : $etiquette -> $attendu tâches"
}

# Envoi sans navigateur : jeton fixe et en-tête Origin, c'est la protection CSRF sans état de Symfony.
# ajouter <titre déjà encodé> <options de curl...>
ajouter() {
  titre="$1"
  shift
  requete "$dossier/corps" --request POST --header "Origin: $site" "$@" \
    --data-raw "task[title]=$titre&task[_token]=csrf-token" "$site/"
}

echo "== Accueil et tri =="
verifier_nombre "accueil des fixtures" 12
requete "$dossier/tri" "$site/?tri=titre"
[ "$statut" = "200" ] || echec "tri par titre" "attendu : statut 200" "reçu    : statut $statut"
ordre_recu="$(titres_de_la_page < "$dossier/tri" | cut -f 2 | paste -sd '|' -)"
[ "$ordre_recu" = "$ordre_attendu" ] \
  || echec "tri par titre dans l'ordre français" "attendu : $ordre_attendu" "reçu    : $ordre_recu"
echo "OK : tri par titre dans l'ordre français"

echo "== Ajout =="
# Sans JavaScript : redirection 303 vers la liste, la tâche y figure ensuite.
ajouter "Contr%C3%B4le%20sans%20Turbo"
[ "$statut" = "303" ] || echec "ajout sans Turbo" "attendu : statut 303" "reçu    : statut $statut"
# La redirection garde le filtre et le tri de la vue, ici ceux par défaut.
[ "$(entete location)" = "/?etat=toutes&tri=recentes" ] \
  || echec "ajout sans Turbo" "attendu : redirection vers /?etat=toutes&tri=recentes" "reçu    : $(entete location)"
echo "OK : ajout sans Turbo -> 303 vers la liste"
verifier_nombre "la tâche ajoutée sans Turbo est listée" 13
# Avec Turbo : un flux de remplacements, en 200.
ajouter "Contr%C3%B4le%20avec%20Turbo" --header "Accept: text/vnd.turbo-stream.html, text/html"
[ "$statut" = "200" ] || echec "ajout avec Turbo" "attendu : statut 200" "reçu    : statut $statut"
type_recu="$(entete content-type)"
case "$type_recu" in
  text/vnd.turbo-stream.html*) ;;
  *) echec "ajout avec Turbo" "attendu : Content-Type text/vnd.turbo-stream.html" "reçu    : $type_recu" ;;
esac
grep -qaF '<turbo-stream action="replace" target="tasks">' "$dossier/corps" \
  || echec "ajout avec Turbo" "attendu : un flux qui remplace la liste" "reçu    : (flux absent)"
echo "OK : ajout avec Turbo -> 200, text/vnd.turbo-stream.html"
verifier_nombre "la tâche ajoutée avec Turbo est listée" 14

# Retire les deux tâches de contrôle, par le même chemin que le bouton « Supprimer ».
for titre in "$titre_sans_turbo" "$titre_avec_turbo"; do
  for id in $(titres_de_la_page < "$dossier/accueil" | awk -F '\t' -v titre="$titre" '$2 == titre { print $1 }'); do
    requete "$dossier/corps" --request POST --header "Origin: $site" --data-raw "_csrf_token=csrf-token" "$site/taches/$id/supprimer"
    [ "$statut" = "303" ] || echec "suppression de « $titre »" "attendu : statut 303" "reçu    : statut $statut"
  done
done
verifier_nombre "les tâches de contrôle sont supprimées" 12

echo "== Requêtes refusées =="
premier="$(titres_de_la_page < "$dossier/accueil" | head -n 1 | cut -f 1)"
[ -n "$premier" ] || echec "identifiant d'une tâche" "attendu : au moins une tâche sur l'accueil" "reçu    : aucune"
requete "$dossier/corps" --request POST --header "Origin: $site" --data-raw "done=1" "$site/taches/$premier/etat"
[ "$statut" = "403" ] || echec "changement d'état sans jeton" "attendu : statut 403" "reçu    : statut $statut"
echo "OK : changement d'état sans jeton -> 403"
requete "$dossier/corps" --request POST --header "Origin: https://autre-site.example" \
  --data-raw "done=1&_csrf_token=csrf-token" "$site/taches/$premier/etat"
[ "$statut" = "403" ] || echec "changement d'état depuis un autre site" "attendu : statut 403" "reçu    : statut $statut"
echo "OK : changement d'état depuis un autre site -> 403"
# Un titre en UTF-8 invalide (%E9 est un « é » en Latin-1) ou contenant un octet nul est refusé sans erreur 500.
ajouter "%E9"
[ "$statut" = "422" ] || echec "titre en UTF-8 invalide" "attendu : statut 422" "reçu    : statut $statut"
echo "OK : titre en UTF-8 invalide -> 422"
ajouter "a%00b"
[ "$statut" = "422" ] || echec "titre avec un octet nul" "attendu : statut 422" "reçu    : statut $statut"
echo "OK : titre avec un octet nul -> 422"
verifier_nombre "les refus n'ont rien ajouté" 12

echo "== Importmap =="
# Les adresses et les empreintes annoncées dans la page : chaque fichier doit répondre 200 et avoir cette empreinte.
sed -n '/<script type="importmap"/,/<\/script>/p' "$dossier/accueil" > "$dossier/importmap"
[ -s "$dossier/importmap" ] || echec "importmap" "attendu : un bloc <script type=\"importmap\"> sur l'accueil" "reçu    : aucun"
# Les fichiers sont les valeurs de la section « imports » qui commencent par /assets/ (les « data: » n'en sont pas).
fichiers="$(sed -n '/"imports"/,/"integrity"/p' "$dossier/importmap" | sed -n 's/^ *"[^"]*": *"\(\/assets\/[^"]*\)".*/\1/p')"
[ -n "$fichiers" ] || echec "importmap" "attendu : des fichiers sous /assets/" "reçu    : aucun"
total=0
for fichier in $fichiers; do
  annoncee="$(sed -n '/"integrity"/,$p' "$dossier/importmap" | sed -n "s|^ *\"$fichier\": *\"\\(sha384-[^\"]*\\)\".*|\\1|p")"
  [ -n "$annoncee" ] || echec "importmap : $fichier" "attendu : une empreinte sha384 annoncée" "reçu    : aucune"
  requete "$dossier/fichier" "$site$fichier"
  [ "$statut" = "200" ] || echec "importmap : $fichier" "attendu : statut 200" "reçu    : statut $statut"
  calculee="sha384-$(openssl dgst -sha384 -binary "$dossier/fichier" | openssl base64 -A)"
  [ "$calculee" = "$annoncee" ] \
    || echec "importmap : $fichier" "attendu : $annoncee" "reçu    : $calculee"
  echo "OK : $fichier -> 200, empreinte conforme"
  total=$((total + 1))
done
echo "OK : $total fichiers de l'importmap vérifiés."

echo "OK : tous les contrôles du site passent."

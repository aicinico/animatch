# Animatch — Instructions pour Claude

## Le projet

Animatch (nom provisoire) est un POC d'application « Tinder-like » d'adoption
de chats et de chiens, qui met en relation des refuges et des adoptants.

Avant toute tâche, lire :
- `docs/cadrage.md` : cadrage métier (validé)
- `docs/architecture.md` : choix techniques, modèle de données, stratégie de
  tests, découpage en étapes (validé)

Ces décisions ont été débattues une par une : ne pas les remettre en cause
sans raison sérieuse, et toujours en le signalant explicitement.

## Qui est Nicolas

- QA Engineer. Écrit des tests E2E Playwright en TypeScript (Page Object
  Model, fixtures personnalisées, organisation par fonctionnalité), des tests
  d'API avec Bruno et des tests de charge avec Artillery, mais se considère
  encore novice dans ce domaine.
- **Part de zéro en développement web** : n'a jamais construit de site web.
  A les bases en HTML et CSS, mais ne connaît ni React, ni PHP, ni Symfony,
  ni le fonctionnement d'un serveur ou d'une API côté développeur.
- Connaît Git uniquement via une interface graphique, sans en maîtriser les
  concepts. Peu à l'aise avec le terminal. Veut progresser sur les deux.
- Objectifs du projet : apprendre, faire une démo à des refuges, et
  **valoriser son profil sur son CV** (le dépôt public est une vitrine).
- En conséquence :
  - **ne rien supposer de connu** : expliquer les concepts de base (HTTP,
    API, base de données, composant, etc.) et chaque outil la première fois
    qu'il apparaît — ce qu'il fait, pourquoi on l'utilise, comment le tester ;
  - **Git en ligne de commande** : expliquer chaque commande et ses options
    la première fois, faire taper les commandes importantes par Nicolas ;
  - préférer des **pull requests petites** et commentées, pour que chaque
    ligne puisse être comprise à la relecture — Nicolas doit pouvoir
    expliquer et défendre tout le code en entretien ;
  - quand c'est formateur, **faire faire à Nicolas** plutôt que tout faire à
    sa place ;
  - avancer à un rythme qui privilégie la compréhension à la vitesse.
- Communiquer en français.

## Processus avant toute modification de code

Avant chaque proposition d'édition du code, suivre ce déroulé :

1. **Expliquer en détail** ce que tu souhaites implémenter : le problème visé,
   l'approche retenue, et le code proposé (affiché dans le chat, sans toucher
   aux fichiers).
2. **Présenter les avantages et les inconvénients** de la proposition, ainsi
   que les alternatives écartées quand il y en a.
3. **Débattre** : attends-toi à ce que Nicolas pose des questions et challenge
   la proposition. Réponds sur le fond, défends tes choix quand ils sont
   justifiés, et révise la proposition quand l'objection est fondée.
4. **Attendre la décision explicite** : n'applique les changements qu'une fois
   le débat terminé et que Nicolas demande explicitement de les appliquer
   (« applique », « vas-y »). Il peut aussi décider de ne pas les appliquer.

Choisir une solution (« je veux la solution X ») n'est pas un feu vert pour
l'écrire : seule une demande explicite d'application l'est.

Cette règle s'applique aussi aux actions enchaînées à une édition (relancer les
tests après modification, commit, push, création de pull request).
L'investigation en lecture seule (lire des fichiers, des traces, des logs) ne
nécessite pas d'accord préalable.

## Conventions

- Code en anglais ; interface, documentation et pull requests en français.
- Une branche et une pull request par fonctionnalité ; Conventional Commits.
- Dépôt public : **ne jamais commiter de secret** (utiliser `.env.local`).
- Tests : **reportés** (décisions du 27/11 et du 29/12/2026) — on construit
  d'abord l'appli ; c'est Nicolas qui dira quand s'y mettre. D'ici là, on
  n'écrit pas de nouveaux tests ; ceux qui existent
  restent en place et tournent en CI. À chaque PR, ajouter ses points
  critiques à la liste « À tester plus tard ». Au moment de s'y mettre : pas
  de TDD ; on cible les zones critiques (règles métier, droits d'accès, cycle
  de vie) plutôt qu'un pourcentage de couverture.

## Avancement

- [x] Cadrage métier et architecture
- [x] Étape 0 — Socle
  - [x] PR 0.1 : `CLAUDE.md`, `docs/`, `README.md`, `.gitignore`
  - [x] PR 0.2 : Dev Container
  - [x] PR 0.3 : API (symfony-docker, API Platform, PostGIS, Mailpit, route `/health`)
  - [x] PR 0.4 : Interface (Vite + React + TypeScript)
  - [x] PR 0.5a : PHPUnit (test fonctionnel de `/health`)
  - [x] PR 0.5b : Collection Bruno
  - [x] PR 0.5c : Playwright (tests d'API et de l'interface)
  - [x] PR 0.6 : Intégration continue (GitHub Actions)
- [x] Étape 1 — Comptes
  - [x] PR 1.1 : inscription et connexion (#10)
    - [x] Entité `User` (rôle unique via l'enum `UserRole`) et sa migration
    - [x] Inscription adoptant : `POST /api/register/adopter` (rôle imposé
      par le serveur, l'inscription des refuges vient à l'étape 2)
    - [x] Connexion JWT : `POST /api/login`, jeton de 15 minutes, clés
      générées au démarrage du conteneur (hors production), e-mail
      normalisé comme à l'inscription
    - [x] Écrans React d'inscription et de connexion (Tailwind, shadcn/ui,
      React Router, React Hook Form) ; appels à l'API avec `fetch` (et non
      openapi-fetch + TanStack Query comme prévu dans l'architecture) ;
      jeton gardé en mémoire
    - Reporté : traduction en français des messages d'erreur de l'API
  - [x] PR 1.2 : jeton de rafraîchissement avec rotation
    - [x] API : gesdinet/jwt-refresh-token-bundle v2.3 (la v3 exige
      Symfony 8.1), jeton de 30 jours à usage unique, haché en base,
      route `POST /api/token/refresh`
    - [x] Interface : jeton de rafraîchissement dans le `localStorage`,
      session restaurée au rechargement (dans `main.tsx`, avant React)
    - Reporté à la PR 1.3 : rafraîchissement automatique quand le jeton
      d'accès expire (aucune page ne l'utilise encore)
    - Reporté : détection de réutilisation (`docs/architecture.md` §14)
  - [x] PR 1.3 : rôles et règles d'accès
    - [x] API fermée par défaut (`access_control`) : seules la santé, la
      connexion, le rafraîchissement, la déconnexion, l'inscription
      adoptant et la documentation restent publiques
    - [x] `GET /api/me` : e-mail et rôle du compte connecté
    - [x] Interface : « Connecté en tant que… » sur l'accueil, `apiFetch`
      (jeton envoyé, rafraîchissement automatique sur 401, un seul
      rafraîchissement à la fois), bouton « Se déconnecter » qui annule
      le jeton de rafraîchissement (`POST /api/token/invalidate`)
    - Reporté aux étapes 2 et 3 : Voters (règles fines par objet, quand
      refuges et animaux existeront)
  - [x] PR 1.4 : vérification de l'e-mail
    - [x] API : VerifyEmailBundle, lien signé valable une heure, envoyé à
      l'inscription (Mailpit en développement), route publique
      `POST /api/verify-email` ; colonne renommée `email_verified`
    - [x] `GET /api/me` renvoie aussi `emailVerified`
    - [x] Interface : page `/verifier-email`, bandeau « Confirmez votre
      adresse e-mail » sur l'accueil ; connexion autorisée sans vérification
    - Reporté : bouton « Renvoyer l'e-mail » (lien expiré)
  - [x] PR 1.5 : mot de passe oublié
    - [x] API : ResetPasswordBundle, `POST /api/forgot-password` (toujours
      204, une demande par heure) et `POST /api/reset-password` (lien
      valable une heure, à usage unique, déconnecte tous les appareils)
    - [x] Interface : lien « Mot de passe oublié ? », pages
      `/mot-de-passe-oublie` et `/nouveau-mot-de-passe`
    - Reporté : envoi des e-mails en différé (Messenger), pour que le temps
      de réponse ne trahisse pas l'existence d'un compte
- [x] Étape 2 — Refuges et admin
  - [x] PR 2.1 : inscription d'un refuge (#15)
    - [x] Entité `Advertiser` (type `SHELTER`, statut `PENDING` /
      `VALIDATED` / `REJECTED`, motif de refus), liée 1:1 au compte
    - [x] `POST /api/register/shelter` : crée le compte (`ROLE_SHELTER`)
      et la fiche en une seule fois, envoie l'e-mail de vérification ;
      SIRET / RNA, code postal et téléphone vérifiés, sans espace
    - [x] Interface : choix « adoptant / refuge » en haut de
      `/inscription`, composant `TextField`
    - Reporté : position GPS (PR 2.2), logo (étape 3), acceptation
      automatique (étape 6) ; e-mail de contact = celui du compte
  - [x] PR 2.2 : géocodage de l'adresse (#16)
    - [x] Colonne `location` (point PostGIS, jsor/doctrine-postgis),
      extension PostGIS activée par la migration (base de test)
    - [x] Latitude et longitude obligatoires à l'inscription, limitées à
      la France métropolitaine et à la Corse
    - [x] Interface : suggestions d'adresses de la Géoplateforme de l'IGN
      (appelée depuis le navigateur), le clic remplit l'adresse et garde
      le point ; le point est oublié si l'adresse est retouchée
    - Reporté : navigation au clavier dans la liste (Combobox, étape 10),
      index spatial (étape 10), outre-mer
  - [x] PR 2.3 : espace admin (validation, refus avec motif) (#18)
    - [x] EasyAdmin sur `/admin` : liste des refuges, seuls le statut et le
      motif de refus sont modifiables ; motif obligatoire en cas de refus
    - [x] Connexion HTTP Basic réservée à `ROLE_ADMIN` ; compte créé avec
      la commande `app:create-admin`
    - [x] E-mail au refuge quand il est validé ou refusé
    - Reporté : page de connexion, déconnexion et limite de tentatives
      (avant une mise en ligne)
  - [x] PR 2.4 : correction de la fiche après un refus (#19)
    - [x] API : `GET /api/me/shelter` (fiche, statut, motif) et
      `PUT /api/me/shelter` (refuge refusé uniquement, repasse en attente)
    - [x] Interface : statut du refuge sur l'accueil, page `/mon-refuge`,
      champs communs avec l'inscription (`ShelterFields`)
    - Reporté : modification de la fiche par un refuge validé
- [x] Étape 3 — Fiches animaux
  - [x] PR 3.1 : API des fiches animaux (champs communs) (#20)
    - [x] Entité `Animal`, liée à la fiche du refuge ; ententes à trois
      réponses (oui, non, inconnu)
    - [x] `GET` / `POST /api/me/animals`, `GET` / `PATCH
      /api/me/animals/{id}` : un refuge ne voit que ses animaux, et doit
      être validé pour en publier
    - Reporté : suppression d'une fiche créée par erreur
  - [x] PR 3.2 : interface « Mes animaux » (#21)
    - [x] Pages `/mes-animaux` (liste) et `/mes-animaux/nouveau` ou
      `/mes-animaux/:id` (même formulaire), lien sur l'accueil d'un
      refuge validé, composant `SelectField`
    - Reporté : listes déroulantes de shadcn/ui (étape 10)
  - [x] PR 3.3 : champs propres aux chiens (#22)
    - [x] Gabarit, énergie et catégorie obligatoires pour un chien ;
      propreté, rappel, laisse et solitude à trois réponses
    - [x] Champs effacés par le serveur si l'animal n'est pas un chien
    - [x] Interface : bloc `DogFields`, affiché si l'espèce est « Chien »
    - À vérifier avant un pilote : règles de cession des chiens de
      1re catégorie
  - [x] PR 3.4 : photos (#23)
    - [x] `POST /api/me/animals/{id}/photos` et `DELETE
      /api/me/animals/{id}/photos/{photoId}` ; 6 photos et 10 Mo maximum
    - [x] Deux fichiers WebP par photo (carte 1080 px, miniature 300 px),
      original et position GPS non conservés ; Intervention Image et
      Flysystem, fichiers dans `api/public/uploads/`
    - [x] Interface : ajout et suppression dans la fiche (`AnimalPhotos`,
      enregistrés tout de suite), miniature dans la liste ; après une
      création, le refuge arrive sur la fiche pour ajouter les photos
    - Reporté : choix de l'ordre (la première photo est la principale)
  - [x] PR 3.5 : critères de tri (#24)
    - [x] Six champs dans `Animal` (extérieur, logement, enfants, chats,
      chiens, absence maximum pour un chien) ; aucun critère par défaut
    - [x] Interface : bloc `ScreeningFields` en bas de la fiche
    - Reporté : application des critères aux candidatures (étape 6) ;
      choix de les montrer ou non à l'adoptant (PR 5.1 : non)
  - [x] PR 3.6 : données de démonstration (#25)
    - [x] `make load-demo` : efface la base locale, puis lance
      `app:load-demo` (6 comptes, 12 animaux), absente en production
    - [x] Ni Foundry ni DoctrineFixturesBundle ; Foundry réexaminé à
      l'étape 4 bis
    - Reporté : animaux réservés ou adoptés (quand le statut sera
      modifiable)
- [x] Étape 4 — Profil adoptant
  - [x] PR 4.1 : API du profil (champs obligatoires) (#26)
    - [x] Entité `AdopterProfile`, liée 1:1 au compte ; mêmes listes de
      valeurs que les critères de tri d'un animal
    - [x] `GET` et `PATCH /api/me/profile` : `PATCH` crée le profil la
      première fois, puis le modifie ; `GET` → 404 avant cela
    - [x] Animaux déjà présents : une liste, vide si aucun
  - [x] PR 4.2 : page « Mon profil » (#27)
    - [x] Page `/mon-profil` (création et modification), encart sur
      l'accueil d'un adoptant (`AdopterStatus`)
    - [x] Animaux déjà présents : case « Aucun » à l'écran, liste vide
      envoyée à l'API
    - Reporté à l'étape 5 : bloquer le swipe tant que le profil est vide
  - [x] PR 4.3 : localisation (GPS ou adresse) et rayon de recherche (#28)
    - [x] Ville, latitude, longitude et rayon (50 km par défaut) dans
      `AdopterProfile` ; point arrondi à 1 km environ par le serveur
    - [x] Interface : `LocationField` (suggestions de l'IGN ou bouton
      « Utiliser ma position »)
    - Reporté : curseur pour le rayon (étape 10)
  - [x] PR 4.4 : champs facultatifs et indice de complétude (#29)
    - [x] Expérience et présentation (textes libres), photo de profil
      (`POST` et `DELETE /api/me/profile/photo`, mêmes règles que les
      photos d'animaux grâce à `PhotoUploader`)
    - [x] Indice calculé par l'API : 60 % au départ, photo 20 %,
      expérience 10 %, présentation 10 % ; barre sur l'accueil
    - À décider avant un pilote : photo visible sans connexion par qui
      possède son adresse (nom aléatoire impossible à deviner)
- [ ] Étape 4 bis — Tests de rattrapage : reportée (décision du 29/12/2026),
  Nicolas dira quand la faire
- [ ] Étape 5 — Découverte et swipe
  - [x] PR 5.1 : API de découverte (#30)
    - [x] `GET /api/me/discovery` (adoptant) : animaux disponibles des
      refuges validés, de l'espèce recherchée et dans le rayon, les plus
      proches d'abord, 20 au maximum ; profil ou lieu absent → 409
    - [x] Distance calculée par PostGIS (`ST_DWithin`, `ST_Distance`,
      déclarées dans `doctrine.yaml`)
    - [x] Critères de tri jamais renvoyés à l'adoptant
    - Reporté : index spatial (étape 10, à mesurer avec Artillery)
  - [x] PR 5.2 : écran avec les cartes, photos de démonstration
    - [x] Page `/decouvrir` : une carte à la fois (`AnimalCard`), lien vers
      « Mon profil » si le profil est vide, message quand il n'y a plus
      d'animaux ; lien sur l'accueil d'un adoptant
    - [x] Bouton « Animal suivant », provisoire (remplacé à la PR 5.4)
    - [x] Animaux sans photo exclus par l'API
    - [x] 12 photos CC0 dans `api/demo/photos/` (auteurs dans
      `CREDITS.md`) ; `make load-demo` vide aussi `api/public/uploads/`
  - [ ] PR 5.3 : fiche détaillée (ententes, santé, frais, éducation),
    avec la mention légale des chiens catégorisés
  - [ ] PR 5.4 : like et refus avec des boutons, règle de réapparition
  - [ ] PR 5.5 : geste de swipe animé
- [ ] Étapes 6 à 10 : voir `docs/architecture.md` §13

Tenir cette section à jour à la fin de chaque pull request (avec son numéro).
Quand une étape se termine, la cocher ici et dans le `README.md`.

## À tester plus tard

- PR 1.1 : mot de passe haché en base, rôle envoyé par le client ignoré,
  connexion insensible aux majuscules, même message d'erreur pour un e-mail
  inconnu et un mauvais mot de passe, écrans d'inscription et de connexion
- PR 1.2 : connexion qui renvoie aussi un jeton de rafraîchissement, échange
  contre de nouveaux jetons, ancien jeton refusé (rotation), jeton haché en
  base, session gardée au rechargement, faux jeton supprimé du navigateur
- PR 1.3 : API fermée par défaut (route protégée sans jeton → 401, routes
  publiques accessibles), `/api/me` (401 sans jeton ou avec un faux jeton,
  jamais le mot de passe), un seul rafraîchissement pour deux requêtes
  simultanées, déconnexion (jeton de rafraîchissement annulé puis refusé)
- PR 1.4 : e-mail envoyé à l'inscription (lu dans Mailpit), vrai lien → 204
  et compte vérifié, lien trafiqué ou expiré → 400, compte inconnu → même
  réponse qu'un lien trafiqué, `emailVerified` dans `/api/me`, bandeau
  affiché puis disparu après le clic
- PR 1.5 : même réponse 204 pour un e-mail connu ou inconnu, e-mail reçu
  (Mailpit) avec un lien vers `/nouveau-mot-de-passe`, une seule demande
  par heure, vrai code → mot de passe changé, code faux, expiré ou réutilisé
  → 400, mot de passe trop court → 422, jetons de rafraîchissement annulés
  après le changement, parcours complet dans l'interface
- PR 2.1 : inscription d'un refuge → compte `ROLE_SHELTER` et fiche
  `PENDING` créés ensemble, rôle et statut envoyés par le client ignorés,
  SIRET / RNA, code postal et téléphone mal formés → 422 avec le bon
  message, e-mail déjà utilisé → 422 et aucune fiche créée, champs du
  refuge non envoyés par une inscription adoptant, bascule adoptant /
  refuge dans l'interface
- PR 2.2 : inscription refuge sans point → 422 sous le champ Adresse,
  point hors de France (ou latitude et longitude inversées) → 422, point
  enregistré dans le bon ordre (longitude d'abord), un seul appel à l'IGN
  pendant la frappe, clic sur une suggestion → champs remplis, point
  oublié si l'adresse est retouchée, IGN injoignable → pas de plantage
- PR 2.3 : `/admin` sans connexion → 401, avec un compte refuge → 403,
  refus sans motif → 422, un seul e-mail par changement de statut, motif
  effacé si le refuge est finalement validé, création et suppression
  bloquées, `app:create-admin` (mot de passe trop court, e-mail déjà pris)
- PR 2.4 : `/api/me/shelter` sans jeton → 401, compte adoptant → 404,
  correction d'un refuge en attente ou validé → 409, statut et motif
  envoyés par le client ignorés, fiche corrigée → de nouveau en attente et
  motif effacé, adresse retouchée sans nouvelle suggestion → 422
- PR 3.1 : `/api/me/animals` sans jeton → 401, compte adoptant → 403,
  refuge en attente ou refusé → 403 à la création et à la modification,
  animal d'un autre refuge → 404 (lecture et modification), statut et
  refuge envoyés par le client ignorés, espèce inconnue ou date future
  → 422, `PATCH` d'un seul champ → les autres inchangés
- PR 3.2 : création puis modification d'un animal dans l'interface,
  formulaire prérempli à l'identique, champ facultatif vidé → bien effacé,
  « Je ne sais pas » conservé, champs obligatoires vides → messages en
  français, animal d'un autre refuge → « introuvable », refuge non validé
  → message clair, lien visible seulement pour un refuge validé
- PR 3.3 : chien sans gabarit, énergie ou catégorie → 422 sous chaque
  champ, chat avec des champs de chien → champs effacés, chien corrigé en
  chat → champs effacés, bloc affiché seulement pour un chien, mention
  légale affichée pour la 1re et la 2e catégorie
- PR 3.4 : photo sans jeton → 401, animal d'un autre refuge → 404 (ajout
  et suppression), refuge non validé → 403, faux JPEG, fichier trop lourd
  ou trop grand → 422 avec un message en français, 7e photo → 422, position
  GPS absente des fichiers créés, photo en portrait à l'endroit, fichiers
  supprimés du disque avec la photo ; dans l'interface : ajout de plusieurs
  photos, photo refusée nommée et suivantes non envoyées, annulation de la
  suppression, miniature dans la liste
- PR 3.5 : animal créé sans critère → aucune exigence, critères enregistrés
  puis réaffichés à l'identique, valeur inconnue → 422, absence maximum
  effacée pour un chat, critère « Absence maximum » affiché seulement pour
  un chien, critère retiré → bien effacé
- PR 3.6 : `make load-demo` deux fois de suite → mêmes données, connexion
  avec chaque compte, `app:load-demo` sur une base déjà remplie → erreur et
  rien d'enregistré, commande absente en production
- PR 4.1 : `/api/me/profile` sans jeton → 401, compte refuge → 403, profil
  pas encore rempli → 404 en lecture, premier `PATCH` → profil créé, deuxième
  → même profil modifié, champ obligatoire absent → 422 et rien d'enregistré,
  non majeur → 422, recherche d'un chien sans temps d'absence → 422, liste
  d'animaux vide acceptée mais liste absente refusée, valeur inconnue → 422
- PR 4.2 : premier remplissage puis modification du profil, formulaire
  prérempli à l'identique (« Aucun » recoché si la liste est vide), champs
  oubliés → messages en français, temps d'absence affiché seulement pour qui
  cherche un chien et effacé en passant à « Un chat », compte refuge ou panne
  → pas de formulaire, encart de l'accueil avant et après remplissage
- PR 4.3 : profil sans lieu → 422 sous « Où cherchez-vous ? », lieu hors de
  France → 422, point arrondi en base, rayon hors limites → 422, lieu retapé
  sans choisir dans la liste → message et rien d'envoyé, position GPS
  acceptée → ville affichée, position refusée → message, IGN injoignable →
  « Ma position »
- PR 4.4 : indice à 60, 70, 80, 90 et 100 % selon les champs remplis, texte
  fait d'espaces non compté, indice et photo envoyés par le client dans le
  `PATCH` ignorés, photo sans jeton → 401, compte refuge → 403, profil pas
  encore rempli → 404, photo remplacée ou supprimée → anciens fichiers
  effacés du disque, faux JPEG → 422, photos d'animaux toujours acceptées
  et refusées comme avant
- PR 5.1 : `/api/me/discovery` sans jeton → 401, compte refuge → 403, profil
  ou lieu absent → 409, animal hors du rayon, réservé, d'une autre espèce ou
  d'un refuge non validé → absent, les plus proches d'abord, distance juste
  (latitude et longitude non inversées), 20 animaux au maximum, critères de
  tri absents de la réponse
- PR 5.2 : animal sans photo absent de la découverte, une carte à la fois
  jusqu'au message de fin, retour à la première photo en changeant d'animal,
  boutons de photo affichés seulement s'il y en a plusieurs, profil ou lieu
  absent → lien vers « Mon profil », compte refuge ou visiteur → message
  d'erreur, une photo par animal après `make load-demo`

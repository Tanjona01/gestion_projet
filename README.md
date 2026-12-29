Gestion de projets - Atelier

Lancer l'application depuis sa racine :
1. symfony serve
2. Ouvrir http://127.0.0.1:8000 (normalement ou similaire)

Comptes
-------
Les clients commencent leur inscription sur /inscription avec leur prenom, nom,
adresse e-mail et mot de passe. Le compte est cree uniquement apres confirmation
de l'adresse par le lien recu par e-mail (valable 24 heures). Un administrateur
ou un assistant associe ensuite ce compte a l'entreprise dans la page Clients.
Plusieurs comptes peuvent etre associes a la meme entreprise et consulter ses
projets. Le lien peut etre renvoye depuis la page de connexion.

Pour envoyer les e-mails, definir MAILER_DSN et MAILER_FROM dans .env.local
avec les parametres SMTP du compte expediteur. MAILER_DSN=null://null (valeur
de developpement par defaut) n'envoie aucun message. Ne pas enregistrer de mot
de passe SMTP dans le fichier .env partage.

Les comptes d'equipe sont crees par commande, depuis un terminal interactif :
1. php bin/console app:team-user:create dev@example.com "Nom complet" developer
2. php bin/console app:team-user:create assistant@example.com "Nom complet" assistant
3. php bin/console app:team-user:create admin@example.com "Nom complet" admin
4. Saisir puis confirmer le mot de passe lorsqu'il est demande.

Droits
------
- Admin : gestion des clients et projets, affectation des developpeurs, etats,
  dates, liens de previsualisation et fichiers.
- Developpeur : gestion des projets qui lui sont affectes, etapes, avancement,
  echeances, liens front-office/back-office et fichiers projet.
- Assistant : gestion des clients, mise a jour de l'etat et de l'avancement,
  telechargement et import de rapports.
- Client : consultation des projets de son entreprise et telechargement des
  rapports, archives de code source et sauvegardes de base de donnees importes.

Projets et fichiers
-------------------
Les etats sont En attente, En cours, Beta, Termine et Abandonne. Terminer un
projet enregistre sa date de fin. Les etapes ordonnees calculent aussi le
pourcentage d'avancement.

Le rapport texte peut etre telecharge depuis chaque projet. Les rapports, les
archives de code source et les sauvegardes de base de donnees sont importes dans
var/project-files, hors du repertoire public. Les fichiers sont proposes au
telechargement selon le role. Une archive n'est pas executee et un dump SQL
n'est pas restaure automatiquement.

La base utilise DATABASE_URL. Appliquer les changements de schema avec :
php bin/console doctrine:migrations:migrate

# Hirondelle-Stock

**Application web de gestion de stock multi-entreprises**

Hirondelle-Stock est une application web permettant aux petites entreprises de gérer simplement leurs produits, leurs cartons et leurs mouvements de stock.

Développée dans le cadre d'un projet lié à **L'Atelier des Hirondelles**, l'application a été pensée pour être simple à utiliser, responsive et adaptable à plusieurs entreprises.

Chaque entreprise dispose de son propre espace de travail et de ses propres données.

## Fonctionnalités

### Gestion des produits

- Création, modification et suppression de produits.
- Gestion des références et des désignations.
- Gestion des couleurs et des tailles.
- Consultation du stock associé à chaque produit.

### Gestion des cartons

- Création et gestion de cartons.
- Attribution d'un code unique à chaque carton.
- Association de plusieurs produits à un même carton.
- Consultation du contenu et du stock de chaque carton.
- Possibilité d'associer un produit à un carton existant.

### Mouvements de stock

- Entrées et sorties de stock.
- Gestion des quantités par produit, couleur, taille et carton.
- Historique des mouvements.
- Contrôle de la cohérence des quantités disponibles.

### Gestion multi-entreprises

- Espaces de travail indépendants par entreprise.
- Isolation des données entre les entreprises.
- Gestion des membres et des rôles.
- Invitations de nouveaux utilisateurs.
- Changement d'entreprise depuis l'interface.

### Authentification et sécurité

- Inscription et connexion des utilisateurs.
- Vérification de l'adresse e-mail.
- Authentification à deux facteurs.
- Prise en charge des passkeys.
- Gestion des sessions et des accès.

### Scan de codes-barres

- Parcours de scan pour accéder à la gestion des mouvements de stock.
- Sélection du carton après le scan.

### Interface

- Interface responsive pour ordinateur, tablette et smartphone.
- Navigation adaptée aux différents espaces de travail.
- Tableau de bord avec indicateurs de stock.

## Technologies utilisées

| Domaine            | Technologies         |
| ------------------ | -------------------- |
| Backend            | PHP, Laravel         |
| Frontend           | React, TypeScript    |
| Framework frontend | Inertia.js           |
| Styles             | Tailwind CSS         |
| Base de données    | MySQL                |
| Authentification   | Laravel Fortify      |
| Outils             | Vite, Wayfinder, Git |
| Environnement      | Linux, Docker        |

## Architecture

L'application repose sur Laravel pour la logique métier et la gestion des données, et React pour l'interface utilisateur.

Inertia.js assure la communication entre le backend Laravel et les pages React, sans nécessiter de développer une API REST séparée pour chaque page.

La gestion multi-entreprises repose sur un système d'équipes. Les produits, cartons et mouvements de stock sont associés à une entreprise afin de garantir l'isolation des données.

## Installation locale

### Prérequis

- PHP 8.4 ou supérieur
- Composer
- Node.js et npm
- MySQL 8.x
- Git

### 1. Cloner le dépôt

```bash
git clone https://github.com/Cyraullie/Hirondelle-Stock.git
cd Hirondelle-Stock
```

### 2. Installer les dépendances

```bash
composer install
npm install
```

### 3. Configurer l'environnement

```bash
cp .env.example .env
php artisan key:generate
```

Configurer ensuite les paramètres de connexion à MySQL dans le fichier `.env`.

### 4. Créer la base de données

Créer une base de données MySQL, puis lancer les migrations :

```bash
php artisan migrate
```

### 5. Lancer l'application

```bash
composer run dev
```

L'application est alors accessible à l'adresse :

```text
http://localhost:8000
```

### 6. Compiler les ressources pour la production

```bash
npm run build
```

## Vérifications et qualité du code

Pour vérifier le formatage et la qualité du code frontend :

```bash
npm run check
```

Pour exécuter les tests Laravel :

```bash
php artisan test
```

## Projet

**Hirondelle-Stock** est développé par Cyril Goldenschue.

Entreprise à l'origine du projet : [L'Atelier des Hirondelles](https://atelier-des-hirondelles.ch).

Dépôt GitHub : [Cyraullie/Hirondelle-Stock](https://github.com/Cyraullie/Hirondelle-Stock)

---

_Projet personnel de développement full-stack._

# Système de Gestion Scolaire - Tanga

Une application complète de gestion scolaire adaptée aux écoles de la République Démocratique du Congo (RDC).

## 🎯 Fonctionnalités

### 👥 Gestion des Utilisateurs
- **Authentification sécurisée** avec sessions PHP
- **Rôles granulaires** : Admin, Enseignant, Élève, Parent
- **Permissions détaillées** par module et action
- **Audit et traçabilité** des actions

### 📚 Module Académique
- **Années académiques** avec périodes scolaires
- **Gestion des élèves** : candidatures, admissions, réinscriptions
- **Gestion des enseignants** avec affectations
- **Classes et matières** avec coefficients
- **Notes et bulletins** avec calculs automatiques

### 💰 Gestion Financière
- **Paiements multi-devises** (CDF, USD)
- **Taux de change** automatiques
- **Factures et reçus** PDF
- **Suivi des impayés**
- **Rapports financiers**

### 👨‍👩‍👧‍👦 Module Parents
- **Profils parents** avec enfants associés
- **Suivi académique** des enfants
- **Suivi des paiements**
- **Communication** et notifications

### 📖 Bibliothèque
- **Catalogue des ressources**
- **Système de prêts**
- **Gestion des abonnés**
- **Alertes de retour**

### 📊 Tableaux de Bord
- **Vue Admin** : statistiques globales
- **Vue Enseignant** : classes et notes
- **Vue Élève/Parent** : notes et paiements

## 🛠️ Technologies

- **Backend** : PHP 7.4+ (sans framework)
- **Base de données** : MySQL 5.7+
- **Frontend** : Bootstrap 5, jQuery
- **Charts** : Chart.js
- **Tables** : DataTables
- **Icons** : Bootstrap Icons, Material Design Icons

## 📋 Prérequis

- PHP 7.4 ou supérieur
- MySQL 5.7 ou supérieur
- Serveur web (Apache/Nginx)
- Extensions PHP : PDO, JSON, Session

## 🚀 Installation

### 1. Cloner le projet
```bash
git clone https://github.com/votre-repo/tanga-system.git
cd tanga-system
```

### 2. Configuration de la base de données
```sql
-- Créer la base de données
CREATE DATABASE tanga_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- Importer le schéma
mysql -u root -p tanga_system < database/schema.sql
```

### 3. Configuration de l'application
```php
// config/database.php
define('DB_HOST', 'localhost');
define('DB_NAME', 'tanga_system');
define('DB_USER', 'votre_utilisateur');
define('DB_PASS', 'votre_mot_de_passe');
```

### 4. Permissions des dossiers
```bash
chmod 755 assets/
chmod 755 uploads/
```

### 5. Accès à l'application
- URL : `http://localhost/tanga-system`
- Compte admin par défaut : `admin` / `admin123`

## 📁 Structure du Projet

```
tanga-system/
├── assets/                 # Ressources statiques
│   ├── css/               # Styles CSS
│   ├── js/                # Scripts JavaScript
│   └── images/            # Images
├── auth/                  # Authentification
├── classes/               # Classes PHP (MVC)
├── config/                # Configuration
├── database/              # Schéma de base de données
├── includes/              # Fichiers communs
├── modules/               # Modules de l'application
│   ├── users/            # Gestion des utilisateurs
│   ├── students/          # Gestion des élèves
│   ├── teachers/          # Gestion des enseignants
│   ├── classes/           # Gestion des classes
│   ├── subjects/          # Gestion des matières
│   ├── grades/            # Notes et bulletins
│   ├── payments/          # Gestion des paiements
│   ├── parents/           # Gestion des parents
│   ├── financial/         # Gestion financière
│   ├── library/           # Gestion de la bibliothèque
│   └── academic/          # Années académiques
└── uploads/               # Fichiers uploadés
```

## 🔐 Sécurité

- **Hachage des mots de passe** avec `password_hash()`
- **Validation des entrées** côté serveur
- **Protection CSRF** sur les formulaires
- **Sessions sécurisées** avec timeout
- **Audit trail** complet des actions

## 🌍 Adaptation RDC

- **Interface en français**
- **Devises locales** (CDF, USD)
- **Système éducatif congolais**
- **Gestion des trimestres**
- **Bulletins adaptés**

## 📱 Responsive Design

- **Mobile-first** avec Bootstrap 5
- **Sidebar collapsible**
- **Tables responsives**
- **Formulaires adaptatifs**

## 🔧 Configuration Avancée

### Variables d'environnement
```php
// config/config.php
define('APP_NAME', 'École Tanga');
define('APP_VERSION', '1.0.0');
define('APP_DEBUG', false);
define('SESSION_TIMEOUT', 3600); // 1 heure
```

### Permissions par rôle
```php
// Exemple de configuration des permissions
$permissions = [
    'admin' => ['*'], // Toutes les permissions
    'teacher' => [
        'students.view', 'students.edit',
        'grades.create', 'grades.edit',
        'classes.view'
    ],
    'student' => [
        'grades.view_own', 'payments.view_own'
    ],
    'parent' => [
        'students.view_children', 'grades.view_children',
        'payments.view_children'
    ]
];
```

## 📊 Base de Données

### Tables principales
- `users` - Utilisateurs du système
- `roles` - Rôles et permissions
- `students` - Informations des élèves
- `teachers` - Informations des enseignants
- `classes` - Classes et niveaux
- `subjects` - Matières et coefficients
- `grades` - Notes et évaluations
- `payments` - Paiements et factures
- `parents` - Informations des parents
- `academic_years` - Années académiques

### Relations
- Un utilisateur peut avoir plusieurs rôles
- Un élève appartient à une classe
- Un enseignant peut enseigner plusieurs matières
- Un parent peut avoir plusieurs enfants

## 🚀 Déploiement

### Production
1. **Serveur web** : Apache/Nginx
2. **PHP** : Version 7.4+ avec extensions
3. **MySQL** : Version 5.7+
4. **SSL** : Certificat SSL recommandé
5. **Sauvegarde** : Base de données quotidienne

### Configuration serveur
```apache
# .htaccess
RewriteEngine On
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^(.*)$ index.php [QSA,L]
```

## 🤝 Contribution

1. Fork le projet
2. Créer une branche feature
3. Commit les changements
4. Push vers la branche
5. Ouvrir une Pull Request

## 📄 Licence

Ce projet est sous licence MIT. Voir le fichier `LICENSE` pour plus de détails.

## 📞 Support

Pour toute question ou problème :
- **Email** : support@tanga-system.com
- **Documentation** : [Wiki du projet](https://github.com/votre-repo/tanga-system/wiki)
- **Issues** : [GitHub Issues](https://github.com/votre-repo/tanga-system/issues)

## 🔄 Changelog

### Version 1.0.0
- ✅ Gestion des utilisateurs avec rôles
- ✅ Module académique complet
- ✅ Gestion financière multi-devises
- ✅ Interface responsive
- ✅ Sécurité renforcée
- ✅ Audit trail complet

---

**Développé avec ❤️ pour les écoles de la RDC**

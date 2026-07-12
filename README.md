Overview
Iron Log is an offline-first fitness tracking PWA that lets users log workouts, manage multiple training programs,
and track progress over time. Built as a single-page vanilla JavaScript frontend backed by a PHP/MySQL API,
with a focus on reliability even without a stable connection.
Key Features
• JWT-based authentication with secure session handling
• Google Sign-In with server-side RS256 token verification
• Offline-first sync engine — logs workouts without internet, syncs when reconnected
• Multi-program support with automatic data migration between programs
• Guided onboarding wizard for new users
• Packaged with Capacitor for future Android/iOS app store submission
Tech Stack
Frontend: Vanilla JavaScript, HTML5, CSS3 (single-file architecture)
Backend: PHP, RESTful API design
Database: MySQL
Auth JWT, Google OAuth (RS256)
Other Capacitor: (native app packaging), Brevo API (transactional email)

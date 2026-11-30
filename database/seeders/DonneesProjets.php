<?php

namespace Database\Seeders;

class DonneesProjets
{
    public static function liste(): array
    {
        return [
            [
                'nom' => 'JobBridge',
                'categorie' => 'pro',
                'secteur' => 'emploi',
                'avancement' => 1,
                'technologies' => ['Laravel', 'Tailwind CSS', 'GSAP', 'API'],
                'annee_debut' => 2026,
                'mis_en_avant' => true,
                'role' => ['fr' => 'Développement', 'nl' => 'Ontwikkeling', 'de' => 'Entwicklung', 'en' => 'Development'],
                'accroche' => [
                    'fr' => 'Chercher un emploi en Belgique à partir de sa commission paritaire.',
                    'nl' => 'Werk zoeken in België op basis van je paritair comité.',
                    'de' => 'Arbeit in Belgien suchen, ausgehend von der eigenen paritätischen Kommission.',
                    'en' => 'Finding a job in Belgium, starting from your joint committee.',
                ],
                'description' => [
                    'fr' => "En Belgique, la commission paritaire détermine une bonne partie des conditions de travail. JobBridge part de là pour organiser la recherche d'emploi.\n\nLes candidats cherchent par métier ou par commission paritaire. Les entreprises disposent d'un espace de gestion et de formules adaptées à leur taille. Un back-office interne et une API documentée complètent la plateforme.\n\nLe centre d'assistance propose une base de connaissances et des tickets. Le site est conçu pour le français, le néerlandais, l'allemand et l'anglais, avec un mode clair et un mode sombre. Il est encore en phase de test.",
                    'nl' => "In België bepaalt het paritair comité een groot deel van de arbeidsvoorwaarden. JobBridge vertrekt daarvan om de zoektocht naar werk te organiseren.\n\nKandidaten zoeken op beroep of op paritair comité. Bedrijven krijgen een beheeromgeving en formules op maat van hun grootte. Een interne backoffice en een gedocumenteerde API vullen het platform aan.\n\nHet ondersteuningscentrum biedt een kennisbank en tickets. De site is ontworpen voor het Frans, Nederlands, Duits en Engels, met een lichte en een donkere modus. Hij zit nog in de testfase.",
                    'de' => "In Belgien bestimmt die paritätische Kommission einen großen Teil der Arbeitsbedingungen. JobBridge geht davon aus, um die Jobsuche zu organisieren.\n\nBewerber suchen nach Beruf oder nach paritätischer Kommission. Unternehmen erhalten einen Verwaltungsbereich und Tarife passend zu ihrer Größe. Ein internes Backoffice und eine dokumentierte API ergänzen die Plattform.\n\nDas Hilfecenter bietet eine Wissensdatenbank und Tickets. Die Website ist für Französisch, Niederländisch, Deutsch und Englisch ausgelegt, mit hellem und dunklem Modus. Sie befindet sich noch in der Testphase.",
                    'en' => "In Belgium, your joint committee determines many of your working conditions. JobBridge uses it as the starting point for organising the job search.\n\nCandidates search by occupation or by joint committee. Companies get a management area and plans suited to their size. An internal back office and a documented API complete the platform.\n\nThe support centre offers a knowledge base and tickets. The website is designed for French, Dutch, German and English, with light and dark modes. It is still in testing.",
                ],
            ],
            [
                'nom' => 'Eurolia',
                'categorie' => 'perso',
                'secteur' => 'jeu_video',
                'avancement' => 2,
                'technologies' => ['Laravel', 'Inertia', 'Vue', 'Tailwind CSS', 'Discord', 'Steam'],
                'annee_debut' => 2026,
                'lien' => 'https://eurolia.romaincrapanzano.be/',
                'role' => ['fr' => 'Développement', 'nl' => 'Ontwikkeling', 'de' => 'Entwicklung', 'en' => 'Development'],
                'accroche' => [
                    'fr' => 'Une entreprise de transport virtuelle et son espace conducteurs.',
                    'nl' => 'Een virtueel transportbedrijf met een eigen omgeving voor chauffeurs.',
                    'de' => 'Eine virtuelle Spedition mit eigenem Fahrerbereich.',
                    'en' => 'A virtual trucking company with its own drivers hub.',
                ],
                'description' => [
                    'fr' => "Eurolia est une entreprise de transport virtuelle sur TruckersMP. Son site public présente l'équipe, les actualités et les événements, avec inscription aux convois.\n\nL'espace conducteurs suit les livraisons, les statistiques, le classement et les qualifications. Une livraison peut être encodée à la main, puis vérifiée, ou envoyée automatiquement par un outil de suivi.\n\nLa connexion passe par Discord, avec un compte Steam associé. L'interface est prévue en neuf langues, avec un thème clair et un thème sombre. Une page présente aussi la charte graphique.",
                    'nl' => "Eurolia is een virtueel transportbedrijf op TruckersMP. De publieke site toont het team, het nieuws en de evenementen, met inschrijving voor konvooien.\n\nDe chauffeursomgeving volgt leveringen, statistieken, het klassement en kwalificaties. Een levering kan met de hand worden ingevoerd en daarna gecontroleerd, of automatisch worden doorgestuurd door een trackingtool.\n\nAanmelden gebeurt via Discord met een gekoppeld Steam-account. De interface is voorzien in negen talen, met een licht en een donker thema. Een aparte pagina toont ook de huisstijl.",
                    'de' => "Eurolia ist eine virtuelle Spedition auf TruckersMP. Die öffentliche Website zeigt das Team, Neuigkeiten und Veranstaltungen, mit Anmeldung zu Konvois.\n\nDer Fahrerbereich erfasst Lieferungen, Statistiken, die Rangliste und Qualifikationen. Eine Lieferung kann von Hand eingetragen und dann geprüft oder automatisch von einem Tracking-Werkzeug übermittelt werden.\n\nDie Anmeldung läuft über Discord mit verknüpftem Steam-Konto. Die Oberfläche ist für neun Sprachen ausgelegt, mit hellem und dunklem Design. Eine eigene Seite zeigt außerdem die Markenrichtlinien.",
                    'en' => "Eurolia is a virtual trucking company on TruckersMP. Its public website presents the team, news and events, with sign-up for convoys.\n\nThe drivers hub tracks deliveries, statistics, the leaderboard and qualifications. A delivery can be logged by hand and then checked, or sent automatically by a tracking tool.\n\nSign-in uses Discord with a linked Steam account. The interface is designed for nine languages, with light and dark themes. A dedicated page also presents the brand guidelines.",
                ],
            ],
            [
                'nom' => 'Axlon',
                'categorie' => 'perso',
                'secteur' => 'jeu_video',
                'avancement' => 1,
                'technologies' => ['C++', 'C#', 'WPF', 'Laravel', 'Inertia', 'Vue', 'Tailwind CSS', 'PostgreSQL', 'Python', 'Discord'],
                'annee_debut' => 2026,
                'lien' => 'https://axlon.romaincrapanzano.be/',
                'role' => ['fr' => 'Développement', 'nl' => 'Ontwikkeling', 'de' => 'Entwicklung', 'en' => 'Development'],
                'accroche' => [
                    'fr' => 'Un multijoueur communautaire pour Euro Truck Simulator 2, avec un permis à points.',
                    'nl' => 'Een community-multiplayer voor Euro Truck Simulator 2, met een rijbewijs met punten.',
                    'de' => 'Ein Community-Mehrspielermodus für Euro Truck Simulator 2, mit Punkteführerschein.',
                    'en' => 'A community multiplayer for Euro Truck Simulator 2, with a points-based licence.',
                ],
                'description' => [
                    'fr' => "Axlon veut permettre de rouler à plusieurs sur Euro Truck Simulator 2, avec trois niveaux de serveurs, du plus réaliste au plus détendu. Un permis à 12 points détermine l'accès aux serveurs les plus exigeants.\n\nLe projet réunit un client de jeu, un lanceur Windows, un serveur multijoueur, un site et un bot Discord. Dans le jeu, un menu circulaire donne notamment accès au statut, aux signalements et aux réglages.\n\nLe site rassemble le permis, les demandes d'appel, une carte en direct et des outils de modération. Il est en ligne, et les serveurs sont encore en préparation.\n\nAxlon est un projet gratuit, indépendant et sans but lucratif. Il n'est pas affilié à SCS Software, l'éditeur du jeu.",
                    'nl' => "Axlon wil het mogelijk maken om samen te rijden in Euro Truck Simulator 2, met drie serverniveaus, van het meest realistische tot het meest ontspannen. Een rijbewijs met 12 punten bepaalt de toegang tot de strengste servers.\n\nHet project omvat een gameclient, een launcher voor Windows, een multiplayerserver, een website en een Discord-bot. In het spel geeft een cirkelvormig menu onder meer toegang tot de status, meldingen en instellingen.\n\nDe site brengt het rijbewijs, beroepsaanvragen, een livekaart en moderatietools samen. Hij staat online, terwijl de servers nog in voorbereiding zijn.\n\nAxlon is een gratis, onafhankelijk project zonder winstoogmerk. Het is niet verbonden aan SCS Software, de uitgever van het spel.",
                    'de' => "Axlon soll gemeinsames Fahren in Euro Truck Simulator 2 ermöglichen, mit drei Serverstufen von sehr realistisch bis entspannt. Ein Führerschein mit 12 Punkten bestimmt den Zugang zu den anspruchsvollsten Servern.\n\nDas Projekt umfasst einen Spielclient, einen Launcher für Windows, einen Mehrspielerserver, eine Website und einen Discord-Bot. Im Spiel bietet ein kreisförmiges Menü unter anderem Zugriff auf Status, Meldungen und Einstellungen.\n\nDie Website vereint Führerschein, Einsprüche, eine Live-Karte und Moderationswerkzeuge. Sie ist online, die Server sind noch in Vorbereitung.\n\nAxlon ist ein kostenloses, unabhängiges Projekt ohne Gewinnabsicht. Es steht in keiner Verbindung zu SCS Software, dem Herausgeber des Spiels.",
                    'en' => "Axlon aims to let people drive together in Euro Truck Simulator 2, with three server levels ranging from the most realistic to the most relaxed. A 12-point licence determines access to the most demanding servers.\n\nThe project brings together a game client, a Windows launcher, a multiplayer server, a website and a Discord bot. In the game, a radial menu gives access to your status, reports, settings and more.\n\nThe website covers the licence, appeals, a live map and moderation tools. It is online, while the servers are still being prepared.\n\nAxlon is a free, independent, non-profit project. It is not affiliated with SCS Software, the game’s publisher.",
                ],
            ],
        ];
    }
}

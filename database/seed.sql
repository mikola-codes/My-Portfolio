USE portfolio_cms;

-- Profile
INSERT INTO profile (id, full_name, headline, bio_short, bio_long, location, email_primary, email_secondary, photo_url, github_url, linkedin_url)
VALUES (
  1,
  'Miko R. Zamora',
  'I build web systems that replace manual work.',
  'BS Computer Science student at Western Mindanao State University focused on practical, secure PHP/MySQL web applications and clean UI/UX.',
  'Detail-oriented Computer Science student with hands-on experience in web application development, relational database design, and IT support. Through my OJT at ECOZONE and full-stack projects like HireHub, GiftHub, and REKORD, I focus on turning messy manual workflows into reliable digital systems.',
  'Zamboanga City, Philippines',
  'mikolairamos@gmail.com',
  'ae202402613@wmsu.edu.ph',
  'assets/img/miko.jpg',
  'https://github.com/mikola-codes',
  'https://www.linkedin.com/in/miko-zamora-b6058b3a7'
) ON DUPLICATE KEY UPDATE full_name = VALUES(full_name);

-- Projects
INSERT INTO projects (id, title, slug, status, role, summary, description, period_label, live_url, repo_url, is_featured, sort_order) VALUES
(1, 'HireHub', 'hirehub', 'live', 'Full-Stack Developer',
 'Full-stack job posting and recruitment portal with role-based access, resume vault, and employer verification.',
 'Built and deployed across Windows (XAMPP) and Ubuntu Linux (VirtualBox/WSL) with a 21-table normalized MySQL schema, PDO prepared statements, CSRF protection, and .htaccess upload security.',
 '2026', NULL, 'https://github.com/mikola-codes/Hirehub', 1, 1),
(2, 'REKORD', 'rekord', 'prototype', 'Mobile & UI/UX Lead',
 'Mobile-first sari-sari store record keeper replacing paper notebooks for daily sales, inventory, and utang.',
 'Developed during the Wadhwani Foundation Venture Journey and validated with 5 Zamboanga City store owners. Features one-tap sales logging, low-stock alerts, utang tracking, and automatic daily summaries.',
 '2026', 'https://rekordd.netlify.app/', 'https://github.com/mikola-codes/Rekord', 1, 2),
(3, 'GiftHub', 'gifthub', 'live', 'Full-Stack Developer',
 'Web-based gift wrapping service request system with normalized SQL database, admin KPI dashboard, and printable documents.',
 'Replaces manual order tracking with automated email notifications, status workflows, and an executive summary dashboard.',
 'Sept – Dec 2025', NULL, 'https://github.com/mikola-codes/Gift-Wrapping-Service-Request-System', 1, 3),
(4, 'ECO-Project', 'eco-project', 'prototype', 'MIS OJT Developer',
 'Institutional system project developed during On-the-Job Training at the ECOZONE MIS Division.',
 'Built in collaboration with the MIS Division team to support internal technical operations and streamline institutional workflows.',
 'Feb – Jun 2026', NULL, 'https://github.com/mikola-codes/ECO-Project', 1, 4)
ON DUPLICATE KEY UPDATE title = VALUES(title);

-- Project Highlights
INSERT INTO project_highlights (project_id, label, details, sort_order) VALUES
(1, 'Public Portal', 'Multi-criteria job search, view tracking, company directory, and Light/Dark mode switcher.', 1),
(1, 'Job Seeker Module', 'Profile builder, .htaccess-protected PDF resume vault, skill-based SQL job recommendations, and interview timetable.', 2),
(1, 'Employer Module', 'SEC/DTI/BIR verification workflow, job posting wizard, applicant pipeline with notes, and CSV export.', 3),
(1, 'Admin Module', 'Executive KPI dashboard, user/job moderation queues, category CRUD, and security audit logs.', 4),
(2, 'Benta & Utang', 'One-tap sales logging with Cash/Utang toggle, quick-cash change calculator, and overdue credit alerts.', 1),
(2, 'Produkto & Kita', 'Real-time stock deduction, low-stock badges, and automatic daily profit/sales summaries.', 2),
(3, 'Operations', 'Normalized SQL schema, automated email notifications, and printable service order documents.', 1),
(4, 'Institutional Scope', 'Developed on-site with the Zamboanga City Special Economic Zone Authority MIS team.', 1);

-- Skills
INSERT INTO skills (id, name, category, sort_order) VALUES
(1, 'PHP 8.2 (PDO)', 'Languages', 1),
(2, 'JavaScript', 'Languages', 2),
(3, 'C++', 'Languages', 3),
(4, 'Kotlin', 'Languages', 4),
(5, 'HTML5 & CSS3', 'Web & Mobile', 1),
(6, 'Bootstrap 5', 'Web & Mobile', 2),
(7, 'TailwindCSS', 'Web & Mobile', 3),
(8, 'Android Studio', 'Web & Mobile', 4),
(9, 'MySQL / MariaDB', 'Databases & DevOps', 1),
(10, 'SQLite / SQL Server', 'Databases & DevOps', 2),
(11, 'Apache / XAMPP', 'Databases & DevOps', 3),
(12, 'Ubuntu Linux & WSL', 'Databases & DevOps', 4),
(13, 'Git & GitHub', 'Tools & Concepts', 1),
(14, 'Figma', 'Tools & Concepts', 2),
(15, 'Database Design (3NF)', 'Tools & Concepts', 3),
(16, 'OOP & Agile', 'Tools & Concepts', 4)
ON DUPLICATE KEY UPDATE name = VALUES(name);

-- Project-Skill links
INSERT IGNORE INTO project_skills (project_id, skill_id) VALUES
(1,1),(1,2),(1,5),(1,6),(1,9),(1,11),(1,12),(1,13),(1,15),
(2,2),(2,5),(2,14),
(3,1),(3,2),(3,5),(3,9),(3,13),
(4,1),(4,5),(4,9),(4,13);

-- Experience (OJT first)
INSERT INTO experiences (title, organization, location, type, period_label, description, sort_order) VALUES
('On-the-Job Trainee, MIS Division', 'ECOZONE (Zamboanga City Special Economic Zone Authority)', 'Zamboanga City', 'ojt', 'Feb – Jun 2026',
 'Supported the MIS Division on internal system development (ECO-Project), IT troubleshooting, and technical operations in a live institutional environment.', 1),
('Mobile & UI/UX Lead (REKORD)', 'Wadhwani Foundation Venture Journey', 'WMSU, Zamboanga City', 'venture', '2026',
 'Designed and prototyped a mobile-first record-keeping web app for sari-sari stores; conducted user interviews and usability testing with 5 local store owners.', 2),
('Administrative Assistant', 'One Nephro Dialysis & Diagnostic Center', 'Zamboanga City', 'work', 'Jun – Aug 2025',
 'Maintained accurate patient and office records, digitized daily documentation, and streamlined administrative workflows using computer tools.', 3),
('Virtual Assistant', 'Silicon Valley Commerce', 'Zamboanga del Sur', 'work', 'Feb – Sep 2024',
 'Managed data entry, online research, and digital file organization across remote team platforms to keep daily operations on schedule.', 4),
('Supreme Student Government (SSG) Officer', 'Talisayan National High School', 'Zamboanga City', 'leadership', '2022 – 2024',
 'Coordinated school-wide programs and represented the student body in planning and administrative meetings.', 5);

-- Education
INSERT INTO education (degree_or_track, institution, location, period_label, notes, sort_order) VALUES
('BS in Computer Science', 'Western Mindanao State University', 'Zamboanga City', '2024 – 2028', 'Expected Graduation: July 2028', 1),
('Senior High School — STEM', 'Talisayan National High School', 'Zamboanga City', '2022 – 2024', NULL, 2);

-- Certifications
INSERT INTO certifications (title, issuer, year_label, sort_order) VALUES
('Responsive Web Design', 'FreeCodeCamp', '2025', 1),
('Effective Communication in the Workplace', 'Alison', '2026', 2),
('Office Etiquette and Professionalism', 'Alison', '2026', 3),
('Beginner''s Guide to Time Management', 'Alison', '2026', 4);

-- Default Admin User (username: admin | password: password)
INSERT INTO admin_users (username, password_hash)
VALUES ('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi')
ON DUPLICATE KEY UPDATE username = VALUES(username);

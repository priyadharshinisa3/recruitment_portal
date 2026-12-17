-- ==============================================================
-- PLACEMENT & RECRUITMENT PORTAL DATABASE SCHEMA & SEED DATA
-- Version: 2.0 (Enhanced Edition)
-- ==============================================================

CREATE DATABASE IF NOT EXISTS recruitment_portal;
USE recruitment_portal;

DROP TABLE IF EXISTS saved_jobs;
DROP TABLE IF EXISTS notifications;
DROP TABLE IF EXISTS interviews;
DROP TABLE IF EXISTS applications;
DROP TABLE IF EXISTS jobs;
DROP TABLE IF EXISTS companies;
DROP TABLE IF EXISTS students;
DROP TABLE IF EXISTS admin;

-- 1. ADMIN TABLE
CREATE TABLE admin (
  admin_id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Default Admin (username: admin | password: admin123)
INSERT INTO admin (username, password) VALUES
('admin', '$2y$10$kTC.dEStHQsheiQyVGWcTO32WJejDOKi8ke7XXera7V./7uNzeHgC');

-- 2. STUDENTS TABLE
CREATE TABLE students (
  student_id INT AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(100) NOT NULL,
  email VARCHAR(100) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  phone VARCHAR(20),
  college VARCHAR(150),
  course VARCHAR(100),
  branch VARCHAR(100),
  bio TEXT,
  graduation_year INT DEFAULT 2026,
  cgpa DECIMAL(4,2),
  resume VARCHAR(255),
  skills TEXT,
  status ENUM('active','blocked') DEFAULT 'active',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Seed Students (password: student123)
INSERT INTO students (student_id, full_name, email, password, phone, college, course, branch, bio, graduation_year, cgpa, resume, skills, status) VALUES
(1, 'Rahul Sharma', 'rahul@example.com', '$2y$10$ywlxepTenm7ZC6bCkBtuo.mXhs7.Hsyor9..GQXualmOpBOOxjLZS', '9876543210', 'Apex Institute of Technology', 'MCA', 'Computer Applications', 'Enthusiastic full-stack developer passionate about building scalable cloud apps and microservices.', 2026, 8.85, 'uploads/Professional_Resume_Template.pdf', 'PHP, MySQL, JavaScript, React, Python, Git', 'active'),
(2, 'Priya Patel', 'priya@example.com', '$2y$10$ywlxepTenm7ZC6bCkBtuo.mXhs7.Hsyor9..GQXualmOpBOOxjLZS', '9876543211', 'National Institute of Engineering', 'B.Tech', 'Computer Science & Engineering', 'Aspiring software engineer interested in machine learning and data engineering.', 2026, 9.20, 'uploads/Professional_Resume_Template.pdf', 'Java, Spring Boot, MySQL, Python, Machine Learning', 'active'),
(3, 'Aman Verma', 'aman@example.com', '$2y$10$ywlxepTenm7ZC6bCkBtuo.mXhs7.Hsyor9..GQXualmOpBOOxjLZS', '9876543212', 'Apex Institute of Technology', 'B.Tech', 'Information Technology', 'Frontend developer focused on responsive UI/UX and web performance.', 2026, 7.60, 'uploads/Professional_Resume_Template.pdf', 'HTML5, CSS3, JavaScript, Vue.js, Tailwind CSS', 'active'),
(4, 'Sneha Reddy', 'sneha@example.com', '$2y$10$ywlxepTenm7ZC6bCkBtuo.mXhs7.Hsyor9..GQXualmOpBOOxjLZS', '9876543213', 'City College of Technology', 'MCA', 'Computer Applications', 'Data analyst skilled in SQL, Tableau, and business intelligence.', 2026, 8.40, 'uploads/Professional_Resume_Template.pdf', 'SQL, Python, Excel, PowerBI, Statistics', 'active');

-- 3. COMPANIES TABLE
CREATE TABLE companies (
  company_id INT AUTO_INCREMENT PRIMARY KEY,
  company_name VARCHAR(150) NOT NULL,
  email VARCHAR(100) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  contact_person VARCHAR(100),
  phone VARCHAR(20),
  website VARCHAR(200),
  address TEXT,
  about TEXT,
  status ENUM('pending','approved','blocked') DEFAULT 'pending',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Seed Companies (password: company123)
INSERT INTO companies (company_id, company_name, email, password, contact_person, phone, website, address, about, status) VALUES
(1, 'TechCorp Global Solutions', 'hr@techcorp.com', '$2y$10$mHNEZNUFalH7DaFcatcqPeZicnPEKyjxXdkCizvTXBbtsmZzf4kv2', 'Anil Mehta', '022-45678901', 'https://techcorp.example.com', 'Tech Park, Sector 5, Bangalore', 'TechCorp is a leading enterprise cloud and IT consultancy firm with 5000+ employees globally.', 'approved'),
(2, 'Innovate Labs & Systems', 'careers@innovatelabs.com', '$2y$10$mHNEZNUFalH7DaFcatcqPeZicnPEKyjxXdkCizvTXBbtsmZzf4kv2', 'Sunita Rao', '080-98765432', 'https://innovatelabs.example.com', 'Cyber City, Phase 2, Hyderabad', 'Innovate Labs specializes in AI-powered financial technology and distributed systems.', 'approved'),
(3, 'CloudScale Technologies', 'talent@cloudscale.com', '$2y$10$mHNEZNUFalH7DaFcatcqPeZicnPEKyjxXdkCizvTXBbtsmZzf4kv2', 'Vikram Joshi', '011-23456789', 'https://cloudscale.example.com', 'DLF Cyber Hub, Gurgaon', 'CloudScale provides hyper-scale infrastructure monitoring and DevOps automation solutions.', 'approved'),
(4, 'NextGen AI Automations', 'contact@nextgenai.com', '$2y$10$mHNEZNUFalH7DaFcatcqPeZicnPEKyjxXdkCizvTXBbtsmZzf4kv2', 'Neha Kapoor', '020-33445566', 'https://nextgenai.example.com', 'Viman Nagar, Pune', 'Startup working on computer vision and generative automation pipelines.', 'pending');

-- 4. JOBS TABLE
CREATE TABLE jobs (
  job_id INT AUTO_INCREMENT PRIMARY KEY,
  company_id INT NOT NULL,
  job_title VARCHAR(150) NOT NULL,
  job_type ENUM('Full-time', 'Part-time', 'Internship', 'Contract') DEFAULT 'Full-time',
  job_description TEXT,
  eligibility TEXT,
  min_cgpa DECIMAL(4,2) DEFAULT 0.00,
  skills_required TEXT,
  openings INT DEFAULT 1,
  package VARCHAR(80),
  location VARCHAR(100),
  last_date DATE,
  status ENUM('open','closed') DEFAULT 'open',
  posted_on TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY(company_id) REFERENCES companies(company_id) ON DELETE CASCADE
);

-- Seed Jobs
INSERT INTO jobs (job_id, company_id, job_title, job_type, job_description, eligibility, min_cgpa, skills_required, openings, package, location, last_date, status) VALUES
(1, 1, 'Associate Software Engineer', 'Full-time', 'Develop and maintain backend APIs, microservices, and database workflows in an agile environment. Opportunities for cross-functional growth.', 'B.Tech / MCA with minimum 65% aggregate or 7.0 CGPA throughout academics.', 7.00, 'Java, PHP, SQL, Git, REST APIs', 5, '₹ 7.50 LPA', 'Bangalore / Hybrid', DATE_ADD(CURDATE(), INTERVAL 25 DAY), 'open'),
(2, 1, 'Full Stack Web Developer', 'Full-time', 'Design modern responsive user interfaces and integrate secure RESTful web services. Work with React and relational databases.', 'Graduates in Computer Science, IT, or MCA (2025/2026 Batch). No standing backlogs.', 7.50, 'JavaScript, React, Node.js or PHP, HTML5/CSS3', 3, '₹ 8.20 LPA', 'Hyderabad', DATE_ADD(CURDATE(), INTERVAL 18 DAY), 'open'),
(3, 2, 'Data Analyst Trainee', 'Full-time', 'Extract, transform, and analyze datasets to drive business intelligence dashboards and operational performance indicators.', 'B.Tech / MCA with good analytical thinking and understanding of relational databases.', 7.00, 'SQL, Python, Excel, PowerBI, Problem Solving', 4, '₹ 6.50 LPA', 'Pune / Remote', DATE_ADD(CURDATE(), INTERVAL 12 DAY), 'open'),
(4, 2, 'AI & Machine Learning Intern', 'Internship', 'Assist the AI engineering team in pre-processing data, training models, and deploying evaluation pipelines.', 'Students with strong proficiency in Python and mathematical foundations.', 8.00, 'Python, NumPy, Scikit-learn, TensorFlow / PyTorch', 2, '₹ 35,000 / month Stipend', 'Hyderabad / Hybrid', DATE_ADD(CURDATE(), INTERVAL 30 DAY), 'open'),
(5, 3, 'Cloud DevOps Engineer', 'Full-time', 'Manage CI/CD build pipelines, containerized deployments using Docker, and cloud infrastructure monitoring.', 'Degree in Computer Science or IT with interest in Linux systems and networking.', 7.20, 'Linux, Docker, CI/CD, AWS or GCP, Bash scripting', 2, '₹ 9.00 LPA', 'Gurgaon / Delhi NCR', DATE_ADD(CURDATE(), INTERVAL 20 DAY), 'open'),
(6, 3, 'Graduate Technical Support Engineer', 'Full-time', 'Provide technical triage, log analysis, and system troubleshooting for enterprise clients.', 'Any graduate with good communication skills and computer fundamentals.', 6.00, 'Troubleshooting, Networking, Linux, Communication', 3, '₹ 5.00 LPA', 'Bangalore', DATE_SUB(CURDATE(), INTERVAL 2 DAY), 'closed');

-- 5. APPLICATIONS TABLE
CREATE TABLE applications (
  application_id INT AUTO_INCREMENT PRIMARY KEY,
  job_id INT NOT NULL,
  student_id INT NOT NULL,
  applied_on TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  status ENUM('applied','shortlisted','rejected','selected') DEFAULT 'applied',
  cover_letter TEXT,
  remarks TEXT,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY(job_id) REFERENCES jobs(job_id) ON DELETE CASCADE,
  FOREIGN KEY(student_id) REFERENCES students(student_id) ON DELETE CASCADE,
  UNIQUE KEY unique_application(job_id,student_id)
);

-- Seed Applications
INSERT INTO applications (application_id, job_id, student_id, applied_on, status, cover_letter, remarks) VALUES
(1, 1, 1, DATE_SUB(NOW(), INTERVAL 4 DAY), 'selected', 'I have hands-on experience in PHP, MySQL, and REST APIs, and would love to contribute to TechCorp Global.', 'Selected after round 2 technical review. Recommended package: ₹ 7.5 LPA.'),
(2, 2, 1, DATE_SUB(NOW(), INTERVAL 3 DAY), 'shortlisted', 'Passionate about frontend and backend synergy.', 'Candidate has good portfolio projects in React.'),
(3, 1, 2, DATE_SUB(NOW(), INTERVAL 2 DAY), 'shortlisted', 'Strong background in data structures and backend Java development.', 'Shortlisted for technical interview.'),
(4, 3, 4, DATE_SUB(NOW(), INTERVAL 5 DAY), 'selected', 'Passionate about data analysis and business visualization.', 'Final selection confirmed. Offer released.'),
(5, 5, 3, DATE_SUB(NOW(), INTERVAL 1 DAY), 'applied', 'Interested in cloud architecture and automation.', 'Under preliminary review.');

-- 6. NOTIFICATIONS TABLE
CREATE TABLE notifications (
  notification_id INT AUTO_INCREMENT PRIMARY KEY,
  student_id INT NOT NULL,
  title VARCHAR(150) NOT NULL,
  message TEXT NOT NULL,
  is_read TINYINT(1) DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY(student_id) REFERENCES students(student_id) ON DELETE CASCADE
);

-- Seed Notifications
INSERT INTO notifications (student_id, title, message, is_read, created_at) VALUES
(1, 'Application Submitted', 'Your application for Associate Software Engineer at TechCorp Global Solutions has been submitted successfully.', 1, DATE_SUB(NOW(), INTERVAL 4 DAY)),
(1, 'Application Status Update', 'Congratulations! Your application for Associate Software Engineer is now: selected.', 0, DATE_SUB(NOW(), INTERVAL 1 DAY)),
(1, 'Interview Scheduled', 'An interview has been scheduled for your Associate Software Engineer role on DATE_ADD(CURDATE(), INTERVAL 3 DAY) at 10:30 AM.', 0, DATE_SUB(NOW(), INTERVAL 2 DAY)),
(2, 'Application Shortlisted', 'Your application for Associate Software Engineer has been shortlisted by TechCorp Global Solutions.', 0, DATE_SUB(NOW(), INTERVAL 1 DAY)),
(4, 'Offer Letter Ready!', 'Congratulations! You have been selected for Data Analyst Trainee at Innovate Labs & Systems.', 0, DATE_SUB(NOW(), INTERVAL 1 DAY));

-- 7. INTERVIEWS TABLE
CREATE TABLE interviews (
  interview_id INT AUTO_INCREMENT PRIMARY KEY,
  student_id INT NOT NULL,
  company_id INT NOT NULL,
  job_id INT NOT NULL,
  interview_date DATE NOT NULL,
  interview_time TIME NOT NULL,
  mode VARCHAR(30) DEFAULT 'Online',
  interview_round VARCHAR(60) DEFAULT 'Technical Round',
  meeting_details TEXT,
  status ENUM('Scheduled','Completed','Passed','Failed','Cancelled') DEFAULT 'Scheduled',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY(student_id) REFERENCES students(student_id) ON DELETE CASCADE,
  FOREIGN KEY(company_id) REFERENCES companies(company_id) ON DELETE CASCADE,
  FOREIGN KEY(job_id) REFERENCES jobs(job_id) ON DELETE CASCADE
);

-- Seed Interviews
INSERT INTO interviews (interview_id, student_id, company_id, job_id, interview_date, interview_time, mode, interview_round, meeting_details, status) VALUES
(1, 1, 1, 1, DATE_ADD(CURDATE(), INTERVAL 3 DAY), '10:30:00', 'Online', 'Final HR & Offer Discussion', 'Google Meet: https://meet.google.com/xyz-tech-rec | Please bring your ID card and academic transcripts.', 'Scheduled'),
(2, 2, 1, 1, DATE_ADD(CURDATE(), INTERVAL 4 DAY), '14:00:00', 'Online', 'Technical Coding Round', 'Zoom link: https://zoom.us/j/123456789 | Round includes live coding and system design basics.', 'Scheduled');

-- 8. SAVED JOBS (BOOKMARKS) TABLE
CREATE TABLE saved_jobs (
  bookmark_id INT AUTO_INCREMENT PRIMARY KEY,
  student_id INT NOT NULL,
  job_id INT NOT NULL,
  saved_on TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (student_id) REFERENCES students(student_id) ON DELETE CASCADE,
  FOREIGN KEY (job_id) REFERENCES jobs(job_id) ON DELETE CASCADE,
  UNIQUE KEY unique_save (student_id, job_id)
);

-- Seed Bookmarks
INSERT INTO saved_jobs (student_id, job_id) VALUES
(1, 3),
(1, 5),
(2, 4);
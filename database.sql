-- QuizFlow University Examination & Assessment Portal
-- Database Schema & Initial Sample Data
--
-- Shared Hosting / phpMyAdmin Import Instructions:
-- 1. Create the database in your hosting panel (or phpMyAdmin) and select it.
-- 2. Import this file into the selected database.
-- (Note: CREATE DATABASE / USE statements are omitted so imports succeed on cPanel, Hostinger, and InfinityFree.)

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `exam_sessions`;
DROP TABLE IF EXISTS `php_sessions`;
DROP TABLE IF EXISTS `attempt_answers`;
DROP TABLE IF EXISTS `quiz_attempts`;
DROP TABLE IF EXISTS `questions`;
DROP TABLE IF EXISTS `announcements`;
DROP TABLE IF EXISTS `quizzes`;
DROP TABLE IF EXISTS `users`;
SET FOREIGN_KEY_CHECKS = 1;

-- 1. Users Table (Admin, Teacher/Faculty, Student)
CREATE TABLE `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(100) NOT NULL UNIQUE,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('admin', 'teacher', 'student') NOT NULL DEFAULT 'student',
  `department` VARCHAR(100) DEFAULT 'Computer Science & Engineering',
  `roll_no_emp_id` VARCHAR(50) DEFAULT NULL,
  `status` ENUM('active', 'inactive', 'pending') NOT NULL DEFAULT 'active',
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Quizzes Table (Created by Faculty with Unique Quiz Access Code)
CREATE TABLE `quizzes` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `faculty_id` INT NOT NULL,
  `title` VARCHAR(200) NOT NULL,
  `subject` VARCHAR(100) NOT NULL,
  `department` VARCHAR(100) NOT NULL DEFAULT 'Computer Science & Engineering',
  `quiz_code` VARCHAR(20) NOT NULL UNIQUE,
  `description` TEXT DEFAULT NULL,
  `duration_minutes` INT NOT NULL DEFAULT 15,
  `passing_score` INT NOT NULL DEFAULT 50,
  `total_marks` INT NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`faculty_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Questions Table
CREATE TABLE `questions` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `quiz_id` INT NOT NULL,
  `question_text` TEXT NOT NULL,
  `option_a` TEXT NOT NULL,
  `option_b` TEXT NOT NULL,
  `option_c` TEXT NOT NULL,
  `option_d` TEXT NOT NULL,
  `correct_option` ENUM('A', 'B', 'C', 'D') NOT NULL,
  `points` INT NOT NULL DEFAULT 1,
  `explanation` TEXT DEFAULT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`quiz_id`) REFERENCES `quizzes`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Active Timed Exam Sessions (Server-Side Timer & Single-Submit Enforcement)
CREATE TABLE `exam_sessions` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `quiz_id` INT NOT NULL,
  `student_id` INT NOT NULL,
  `exam_token` VARCHAR(64) NOT NULL,
  `started_at` DATETIME NOT NULL,
  `expires_at` DATETIME NOT NULL,
  UNIQUE KEY `uq_exam_session_quiz_student` (`quiz_id`, `student_id`),
  FOREIGN KEY (`quiz_id`) REFERENCES `quizzes`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`student_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Quiz Attempts Table
CREATE TABLE `quiz_attempts` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `quiz_id` INT NOT NULL,
  `student_id` INT NOT NULL,
  `total_questions` INT NOT NULL DEFAULT 0,
  `correct_answers` INT NOT NULL DEFAULT 0,
  `score` INT NOT NULL DEFAULT 0,
  `total_marks` INT NOT NULL DEFAULT 0,
  `percentage` DECIMAL(5, 2) NOT NULL DEFAULT 0.00,
  `status` ENUM('passed', 'failed') NOT NULL DEFAULT 'failed',
  `time_taken_seconds` INT NOT NULL DEFAULT 0,
  `started_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `submitted_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`quiz_id`) REFERENCES `quizzes`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`student_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Attempt Answers Table (Student Question Breakdown)
CREATE TABLE `attempt_answers` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `attempt_id` INT NOT NULL,
  `question_id` INT NOT NULL,
  `selected_option` ENUM('A', 'B', 'C', 'D') DEFAULT NULL,
  `is_correct` TINYINT(1) NOT NULL DEFAULT 0,
  FOREIGN KEY (`attempt_id`) REFERENCES `quiz_attempts`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`question_id`) REFERENCES `questions`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Announcements Table
CREATE TABLE `announcements` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `author_id` INT NOT NULL,
  `title` VARCHAR(200) NOT NULL,
  `content` TEXT NOT NULL,
  `target_role` ENUM('all', 'teacher', 'student') NOT NULL DEFAULT 'all',
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`author_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. PHP Sessions Table (Used automatically on Vercel / serverless deployments)
CREATE TABLE `php_sessions` (
  `id` VARCHAR(128) NOT NULL PRIMARY KEY,
  `data` MEDIUMTEXT NOT NULL,
  `last_accessed` INT UNSIGNED NOT NULL,
  INDEX `idx_php_sessions_accessed` (`last_accessed`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ========================================================
-- INITIAL DEMO / SEED DATA (Change default passwords before public launch)
-- Default Passwords:
-- admin:     admin123
-- teachers:  faculty123
-- students:  student123
-- ========================================================

INSERT INTO `users` (`id`, `name`, `email`, `username`, `password`, `role`, `department`, `roll_no_emp_id`, `status`) VALUES
(1, 'Dean Dr. Arthur Vance', 'admin@quizflow.edu', 'admin', '$2y$10$G0pt8RJFD5x6VFOi1LMFtOnxU.TgDXNYu.GFNDddUHJPImHOHvd2y', 'admin', 'University Administration', 'ADM-001', 'active'),
(2, 'Prof. Rajesh Sharma', 'rajesh.sharma@quizflow.edu', 'prof_sharma', '$2y$10$BCMZjMrHG/N2sNuDovRcmehO2qtZ6Nlw1g0vw/jgVqgVbKIvn6DPy', 'teacher', 'Computer Science & Engineering', 'FAC-CS-102', 'active'),
(3, 'Dr. Eleanor Smith', 'eleanor.smith@quizflow.edu', 'dr_smith', '$2y$10$BCMZjMrHG/N2sNuDovRcmehO2qtZ6Nlw1g0vw/jgVqgVbKIvn6DPy', 'teacher', 'Information Technology', 'FAC-IT-208', 'active'),
(4, 'Arun Kumar', 'arun.k@quizflow.edu', 'student_arun', '$2y$10$W2r5tSgrDWQkp2RndfvoNOSmU7IqoYsbNcQmB.cGRb80BklZBr1GW', 'student', 'Computer Science & Engineering', 'CS-2024-041', 'active'),
(5, 'Priya Patel', 'priya.p@quizflow.edu', 'student_priya', '$2y$10$W2r5tSgrDWQkp2RndfvoNOSmU7IqoYsbNcQmB.cGRb80BklZBr1GW', 'student', 'Information Technology', 'IT-2024-088', 'active'),
(6, 'Rohan Verma', 'rohan.v@quizflow.edu', 'student_rohan', '$2y$10$W2r5tSgrDWQkp2RndfvoNOSmU7IqoYsbNcQmB.cGRb80BklZBr1GW', 'student', 'Computer Science & Engineering', 'CS-2024-055', 'active'),
(7, 'Prof. Vikram Mehta', 'vikram.mehta@quizflow.edu', 'prof_mehta', '$2y$10$BCMZjMrHG/N2sNuDovRcmehO2qtZ6Nlw1g0vw/jgVqgVbKIvn6DPy', 'teacher', 'Electronics & Communication', 'FAC-EC-305', 'active'),
(8, 'Dr. Kavita Nair', 'kavita.nair@quizflow.edu', 'prof_nair', '$2y$10$BCMZjMrHG/N2sNuDovRcmehO2qtZ6Nlw1g0vw/jgVqgVbKIvn6DPy', 'teacher', 'Mechanical Engineering', 'FAC-ME-412', 'active'),
(9, 'Prof. Sanjay Kapoor', 'sanjay.kapoor@quizflow.edu', 'prof_kapoor', '$2y$10$BCMZjMrHG/N2sNuDovRcmehO2qtZ6Nlw1g0vw/jgVqgVbKIvn6DPy', 'teacher', 'Management Studies', 'FAC-MG-501', 'pending'),
(10, 'Dr. Meenakshi Iyer', 'meenakshi.iyer@quizflow.edu', 'dr_iyer', '$2y$10$BCMZjMrHG/N2sNuDovRcmehO2qtZ6Nlw1g0vw/jgVqgVbKIvn6DPy', 'teacher', 'Civil Engineering', 'FAC-CE-604', 'pending'),
(11, 'Neha Sharma', 'neha.s@quizflow.edu', 'student_neha', '$2y$10$W2r5tSgrDWQkp2RndfvoNOSmU7IqoYsbNcQmB.cGRb80BklZBr1GW', 'student', 'Electronics & Communication', 'EC-2024-019', 'active'),
(12, 'Kabir Malhotra', 'kabir.m@quizflow.edu', 'student_kabir', '$2y$10$W2r5tSgrDWQkp2RndfvoNOSmU7IqoYsbNcQmB.cGRb80BklZBr1GW', 'student', 'Computer Science & Engineering', 'CS-2024-072', 'active'),
(13, 'Ananya Reddy', 'ananya.r@quizflow.edu', 'student_ananya', '$2y$10$W2r5tSgrDWQkp2RndfvoNOSmU7IqoYsbNcQmB.cGRb80BklZBr1GW', 'student', 'Information Technology', 'IT-2024-103', 'active'),
(14, 'Vikram Joshi', 'vikram.j@quizflow.edu', 'student_vikram', '$2y$10$W2r5tSgrDWQkp2RndfvoNOSmU7IqoYsbNcQmB.cGRb80BklZBr1GW', 'student', 'Mechanical Engineering', 'ME-2024-024', 'active'),
(15, 'Meera Krishnan', 'meera.k@quizflow.edu', 'student_meera', '$2y$10$W2r5tSgrDWQkp2RndfvoNOSmU7IqoYsbNcQmB.cGRb80BklZBr1GW', 'student', 'Civil Engineering', 'CE-2024-033', 'inactive');

-- Seed Quizzes
INSERT INTO `quizzes` (`id`, `faculty_id`, `title`, `subject`, `department`, `quiz_code`, `description`, `duration_minutes`, `passing_score`, `total_marks`, `is_active`) VALUES
(1, 2, 'Data Structures & Algorithms Mid-Term', 'CS301 - Data Structures', 'Computer Science & Engineering', 'CS-4091', 'Assessment covering binary search trees, hash tables, asymptotic time complexity and sorting algorithms.', 15, 60, 5, 1),
(2, 2, 'Full-Stack Web Architectures', 'CS405 - Web Technologies', 'Computer Science & Engineering', 'WEB-2045', 'Evaluation of modern client-server communication, RESTful APIs, HTTP headers, and relational persistence.', 10, 50, 4, 1),
(3, 3, 'Database Management Systems Quiz 1', 'IT202 - DBMS', 'Information Technology', 'IT-8830', 'Fundamentals of relational calculus, SQL join operations, ACID compliance, and B+ tree indexing.', 20, 60, 5, 1),
(4, 7, 'Digital Logic & Microprocessors', 'EC302 - Digital Systems', 'Electronics & Communication', 'EC-5120', 'Boolean simplification, combinational circuits, flip-flops, and 8086 interrupt architecture.', 15, 50, 6, 1),
(5, 2, 'Operating Systems & Concurrency', 'CS402 - Operating Systems', 'Computer Science & Engineering', 'CS-7740', 'Process scheduling, deadlocks, virtual memory paging, and synchronization primitives.', 20, 60, 5, 1),
(6, 8, 'Engineering Thermodynamics Basics', 'ME201 - Thermodynamics', 'Mechanical Engineering', 'ME-3014', 'First and second laws of thermodynamics, Carnot efficiency, entropy, and ideal gas processes.', 15, 50, 4, 1);

-- Seed Questions for Quiz 1 (CS-4091)
INSERT INTO `questions` (`id`, `quiz_id`, `question_text`, `option_a`, `option_b`, `option_c`, `option_d`, `correct_option`, `points`, `explanation`) VALUES
(1, 1, 'What is the worst-case time complexity of searching for an element in an unbalanced Binary Search Tree (BST)?', 'O(1)', 'O(log n)', 'O(n)', 'O(n log n)', 'C', 1, 'In an unbalanced BST (skewed tree), search degrades to linear traversal O(n).'),
(2, 1, 'Which data structure is primarily used to implement Breadth-First Search (BFS) in a graph?', 'Stack', 'Queue', 'Priority Queue', 'Array', 'B', 1, 'Queue follows FIFO ordering which ensures level-by-level traversal in BFS.'),
(3, 1, 'What is the average time complexity of finding an element in a Hash Table with good distribution?', 'O(1)', 'O(n)', 'O(log n)', 'O(n^2)', 'A', 1, 'Hash tables achieve average O(1) constant time lookup via effective hashing.'),
(4, 1, 'Which sorting algorithm is guaranteed to have an O(n log n) running time in the worst case and is stable?', 'Quick Sort', 'Heap Sort', 'Merge Sort', 'Bubble Sort', 'C', 1, 'Merge Sort consistently achieves O(n log n) across best, average, and worst cases and preserves relative element order.'),
(5, 1, 'What does the term "LIFO" stand for in computer science?', 'Last In First Out', 'Last In Fast Output', 'Linear Input Fast Operation', 'Linked Index File Organization', 'A', 1, 'LIFO stands for Last In First Out, characteristic of stack data structures.');

-- Seed Questions for Quiz 2 (WEB-2045)
INSERT INTO `questions` (`id`, `quiz_id`, `question_text`, `option_a`, `option_b`, `option_c`, `option_d`, `correct_option`, `points`, `explanation`) VALUES
(6, 2, 'Which HTTP status code signifies that a resource has been successfully created on the server?', '200 OK', '201 Created', '204 No Content', '301 Moved Permanently', 'B', 1, 'HTTP 201 Created indicates the request succeeded and a new resource was created.'),
(7, 2, 'Which SQL statement clause is used to prevent SQL Injection when implemented via PDO in PHP?', 'Prepared Statements with Parameter Binding', 'Stored Procedures without sanitization', 'Direct String Concatenation', 'MD5 Hashing in Query', 'A', 1, 'Prepared statements separate SQL code from user-supplied data.'),
(8, 2, 'What does CSS Box Model primarily consist of from innermost to outermost?', 'Content, Padding, Border, Margin', 'Margin, Border, Padding, Content', 'Content, Margin, Border, Padding', 'Border, Padding, Margin, Content', 'A', 1, 'The box model layers outwards from Content -> Padding -> Border -> Margin.'),
(9, 2, 'Which superglobal array in PHP holds form data sent via an HTTP POST request?', '$_GET', '$_SESSION', '$_POST', '$_REQUEST_DATA', 'C', 1, '$_POST contains associative array parameters submitted using the POST method.');

-- Seed Questions for Quiz 3 (IT-8830)
INSERT INTO `questions` (`id`, `quiz_id`, `question_text`, `option_a`, `option_b`, `option_c`, `option_d`, `correct_option`, `points`, `explanation`) VALUES
(10, 3, 'Which letter in the ACID transaction model represents the guarantee that transactions are processed reliably even during power loss?', 'Atomicity', 'Consistency', 'Isolation', 'Durability', 'D', 1, 'Durability guarantees committed transaction records persist even across system crashes.'),
(11, 3, 'Which SQL keyword is used to eliminate duplicate rows from a query result set?', 'UNIQUE', 'DISTINCT', 'FILTER', 'GROUP', 'B', 1, 'SELECT DISTINCT removes duplicate records from query outputs.'),
(12, 3, 'What is the primary role of a Foreign Key in a relational schema?', 'To enforce primary indexing', 'To ensure referential integrity between tables', 'To encrypt sensitive data', 'To calculate aggregate functions faster', 'B', 1, 'Foreign keys maintain referential integrity between related entities.'),
(13, 3, 'Which normal form addresses transitive dependencies in a relational table?', 'First Normal Form (1NF)', 'Second Normal Form (2NF)', 'Third Normal Form (3NF)', 'Boyce-Codd Normal Form (BCNF)', 'C', 1, '3NF eliminates transitive dependencies (non-prime attribute depending on another non-prime attribute).'),
(14, 3, 'Which index type is most commonly utilized in relational databases for ranged lookups?', 'Hash Index', 'B+ Tree Index', 'Inverted Index', 'Bitmap Index', 'B', 1, 'B+ Tree indexes store keys in sorted order with linked leaf nodes, making range queries efficient.');

-- Seed Questions for Quiz 4 (EC-5120)
INSERT INTO `questions` (`id`, `quiz_id`, `question_text`, `option_a`, `option_b`, `option_c`, `option_d`, `correct_option`, `points`, `explanation`) VALUES
(15, 4, 'Which logic gate outputs HIGH (1) only when an odd number of inputs are HIGH?', 'NAND', 'NOR', 'XOR', 'XNOR', 'C', 1, 'An XOR gate outputs 1 when the count of HIGH inputs is odd.'),
(16, 4, 'How many select lines are required for a 16-to-1 Multiplexer?', '2', '3', '4', '8', 'C', 1, 'Since 2^4 = 16, a 16-to-1 MUX requires 4 select lines.'),
(17, 4, 'Which flip-flop eliminates the invalid/indeterminate state present in an S-R flip-flop?', 'D Flip-Flop', 'J-K Flip-Flop', 'T Flip-Flop', 'Master-Slave S-R', 'B', 2, 'The J-K flip-flop resolves the S=1, R=1 indeterminate state by toggling.'),
(18, 4, 'In the 8086 microprocessor, which register holds the offset address of the next instruction to be fetched?', 'Stack Pointer (SP)', 'Instruction Pointer (IP)', 'Base Pointer (BP)', 'Code Segment (CS)', 'B', 2, 'CS holds the segment base and IP holds the offset of the next instruction.');

-- Seed Questions for Quiz 5 (CS-7740)
INSERT INTO `questions` (`id`, `quiz_id`, `question_text`, `option_a`, `option_b`, `option_c`, `option_d`, `correct_option`, `points`, `explanation`) VALUES
(19, 5, 'Which CPU scheduling algorithm can suffer from indefinite blocking (starvation) without aging?', 'Round Robin', 'First-Come First-Served', 'Shortest Job First (SJF)', 'Multilevel Feedback Queue', 'C', 1, 'In SJF / priority scheduling, long processes can starve if short jobs keep arriving.'),
(20, 5, 'Which of the following is NOT one of the four Coffman conditions for deadlock?', 'Mutual Exclusion', 'Hold and Wait', 'Preemption', 'Circular Wait', 'C', 1, 'Deadlock requires No Preemption (not Preemption), along with Mutual Exclusion, Hold and Wait, and Circular Wait.'),
(21, 5, 'What hardware component caches recent virtual-to-physical page translations?', 'ALU', 'TLB (Translation Lookaside Buffer)', 'DMA Controller', 'Interrupt Vector Table', 'B', 1, 'The TLB speeds up virtual address translation by caching page table entries.'),
(22, 5, 'What phenomenon occurs when a system spends more time paging than executing processes?', 'Fragmentation', 'Thrashing', 'Spooling', 'Context Switching', 'B', 1, 'Thrashing happens when excessive page faults keep the disk constantly swapping pages.'),
(23, 5, 'Which synchronization primitive uses an integer counter to manage access to multiple identical resources?', 'Mutex', 'Spinlock', 'Counting Semaphore', 'Barrier', 'C', 1, 'Counting semaphores track multiple available resource instances via an integer value.');

-- Seed Questions for Quiz 6 (ME-3014)
INSERT INTO `questions` (`id`, `quiz_id`, `question_text`, `option_a`, `option_b`, `option_c`, `option_d`, `correct_option`, `points`, `explanation`) VALUES
(24, 6, 'Which law of thermodynamics defines thermal equilibrium and serves as the basis for temperature measurement?', 'Zeroth Law', 'First Law', 'Second Law', 'Third Law', 'A', 1, 'The Zeroth Law establishes transitivity of thermal equilibrium.'),
(25, 6, 'In an isothermal process for an ideal gas, which quantity remains constant?', 'Pressure', 'Volume', 'Temperature', 'Entropy', 'C', 1, 'Isothermal means constant temperature (T = constant).'),
(26, 6, 'For a reversible heat engine operating between 600 K and 300 K, what is the Carnot efficiency?', '25%', '50%', '75%', '100%', 'B', 1, 'Carnot efficiency = 1 - (T_cold / T_hot) = 1 - (300 / 600) = 50%.'),
(27, 6, 'Which thermodynamic property measures the degree of disorder or randomness in a system?', 'Enthalpy', 'Internal Energy', 'Entropy', 'Specific Heat', 'C', 1, 'Entropy (S) quantifies microscopic disorder and irreversibility.');

-- Seed Sample Quiz Attempts
INSERT INTO `quiz_attempts` (`id`, `quiz_id`, `student_id`, `total_questions`, `correct_answers`, `score`, `total_marks`, `percentage`, `status`, `time_taken_seconds`, `started_at`, `submitted_at`) VALUES
(1, 1, 4, 5, 4, 4, 5, 80.00, 'passed', 420, DATE_SUB(NOW(), INTERVAL 4 DAY), DATE_SUB(NOW(), INTERVAL 4 DAY)),
(2, 1, 5, 5, 3, 3, 5, 60.00, 'passed', 510, DATE_SUB(NOW(), INTERVAL 3 DAY), DATE_SUB(NOW(), INTERVAL 3 DAY)),
(3, 2, 4, 4, 4, 4, 4, 100.00, 'passed', 290, DATE_SUB(NOW(), INTERVAL 3 DAY), DATE_SUB(NOW(), INTERVAL 3 DAY)),
(4, 2, 6, 4, 1, 1, 4, 25.00, 'failed', 340, DATE_SUB(NOW(), INTERVAL 2 DAY), DATE_SUB(NOW(), INTERVAL 2 DAY)),
(5, 1, 12, 5, 5, 5, 5, 100.00, 'passed', 315, DATE_SUB(NOW(), INTERVAL 2 DAY), DATE_SUB(NOW(), INTERVAL 2 DAY)),
(6, 1, 11, 5, 2, 2, 5, 40.00, 'failed', 490, DATE_SUB(NOW(), INTERVAL 1 DAY), DATE_SUB(NOW(), INTERVAL 1 DAY)),
(7, 2, 13, 4, 3, 3, 4, 75.00, 'passed', 265, DATE_SUB(NOW(), INTERVAL 1 DAY), DATE_SUB(NOW(), INTERVAL 1 DAY)),
(8, 3, 5, 5, 4, 4, 5, 80.00, 'passed', 610, DATE_SUB(NOW(), INTERVAL 18 HOUR), DATE_SUB(NOW(), INTERVAL 18 HOUR)),
(9, 3, 13, 5, 5, 5, 5, 100.00, 'passed', 480, DATE_SUB(NOW(), INTERVAL 14 HOUR), DATE_SUB(NOW(), INTERVAL 14 HOUR)),
(10, 3, 6, 5, 2, 2, 5, 40.00, 'failed', 575, DATE_SUB(NOW(), INTERVAL 10 HOUR), DATE_SUB(NOW(), INTERVAL 10 HOUR)),
(11, 4, 11, 4, 4, 6, 6, 100.00, 'passed', 390, DATE_SUB(NOW(), INTERVAL 8 HOUR), DATE_SUB(NOW(), INTERVAL 8 HOUR)),
(12, 4, 4, 4, 2, 3, 6, 50.00, 'passed', 460, DATE_SUB(NOW(), INTERVAL 6 HOUR), DATE_SUB(NOW(), INTERVAL 6 HOUR)),
(13, 5, 12, 5, 4, 4, 5, 80.00, 'passed', 520, DATE_SUB(NOW(), INTERVAL 4 HOUR), DATE_SUB(NOW(), INTERVAL 4 HOUR)),
(14, 6, 14, 4, 3, 3, 4, 75.00, 'passed', 310, DATE_SUB(NOW(), INTERVAL 2 HOUR), DATE_SUB(NOW(), INTERVAL 2 HOUR));

-- Seed Attempt Answers matching every attempt above
INSERT INTO `attempt_answers` (`attempt_id`, `question_id`, `selected_option`, `is_correct`) VALUES
(1, 1, 'C', 1), (1, 2, 'B', 1), (1, 3, 'A', 1), (1, 4, 'C', 1), (1, 5, 'B', 0),
(2, 1, 'C', 1), (2, 2, 'B', 1), (2, 3, 'C', 0), (2, 4, 'C', 1), (2, 5, 'D', 0),
(3, 6, 'B', 1), (3, 7, 'A', 1), (3, 8, 'A', 1), (3, 9, 'C', 1),
(4, 6, 'A', 0), (4, 7, 'A', 1), (4, 8, 'C', 0), (4, 9, 'A', 0),
(5, 1, 'C', 1), (5, 2, 'B', 1), (5, 3, 'A', 1), (5, 4, 'C', 1), (5, 5, 'A', 1),
(6, 1, 'C', 1), (6, 2, 'B', 1), (6, 3, 'B', 0), (6, 4, 'A', 0), (6, 5, 'C', 0),
(7, 6, 'B', 1), (7, 7, 'A', 1), (7, 8, 'B', 0), (7, 9, 'C', 1),
(8, 10, 'D', 1), (8, 11, 'B', 1), (8, 12, 'B', 1), (8, 13, 'C', 1), (8, 14, 'A', 0),
(9, 10, 'D', 1), (9, 11, 'B', 1), (9, 12, 'B', 1), (9, 13, 'C', 1), (9, 14, 'B', 1),
(10, 10, 'D', 1), (10, 11, 'A', 0), (10, 12, 'B', 1), (10, 13, 'B', 0), (10, 14, 'C', 0),
(11, 15, 'C', 1), (11, 16, 'C', 1), (11, 17, 'B', 1), (11, 18, 'B', 1),
(12, 15, 'C', 1), (12, 16, 'B', 0), (12, 17, 'B', 1), (12, 18, 'A', 0),
(13, 19, 'C', 1), (13, 20, 'C', 1), (13, 21, 'B', 1), (13, 22, 'B', 1), (13, 23, 'A', 0),
(14, 24, 'A', 1), (14, 25, 'C', 1), (14, 26, 'B', 1), (14, 27, 'A', 0);

-- Seed Announcements
INSERT INTO `announcements` (`id`, `author_id`, `title`, `content`, `target_role`, `created_at`) VALUES
(1, 1, 'Semester Mid-Term Online Assessment Guidelines', 'All faculty members are requested to publish their respective course quiz codes before Friday 5:00 PM. Students must ensure stable connectivity during the examination window.', 'all', DATE_SUB(NOW(), INTERVAL 3 DAY)),
(2, 1, 'Faculty Question Bank Verification Reminder', 'Department coordinators should verify passing marks and question point weights before activating examination access codes.', 'teacher', DATE_SUB(NOW(), INTERVAL 2 DAY)),
(3, 2, 'Data Structures & OS Quiz Codes Published', 'Students enrolled in CS301 and CS402 can now attempt assessments using Quiz Codes CS-4091 and CS-7740.', 'student', DATE_SUB(NOW(), INTERVAL 1 DAY)),
(4, 1, 'ECE & Mechanical Practice Quizzes Live', 'Practice assessments EC-5120 (Digital Logic) and ME-3014 (Thermodynamics) are now active on the Student Portal.', 'student', DATE_SUB(NOW(), INTERVAL 6 HOUR));

CREATE DATABASE IF NOT EXISTS school_attendance;

USE school_attendance;

-- Users table with role-based access
CREATE TABLE users (
    user_id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    role ENUM(
        'super_admin',
        'teacher',
        'student'
    ) NOT NULL,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_role (role),
    INDEX idx_status (status)
);

-- Classes/Courses table
CREATE TABLE classes (
    class_id INT PRIMARY KEY AUTO_INCREMENT,
    class_name VARCHAR(100) NOT NULL,
    class_code VARCHAR(20) UNIQUE NOT NULL,
    teacher_id INT NOT NULL,
    schedule VARCHAR(255),
    location_name VARCHAR(100),
    latitude DECIMAL(10, 8),
    longitude DECIMAL(11, 8),
    geofence_radius INT DEFAULT 100 COMMENT 'Radius in meters',
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (teacher_id) REFERENCES users (user_id) ON DELETE CASCADE,
    INDEX idx_teacher (teacher_id),
    INDEX idx_status (status)
);

-- Class enrollments
CREATE TABLE enrollments (
    enrollment_id INT PRIMARY KEY AUTO_INCREMENT,
    student_id INT NOT NULL,
    class_id INT NOT NULL,
    enrolled_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES users (user_id) ON DELETE CASCADE,
    FOREIGN KEY (class_id) REFERENCES classes (class_id) ON DELETE CASCADE,
    UNIQUE KEY unique_enrollment (student_id, class_id),
    INDEX idx_student (student_id),
    INDEX idx_class (class_id)
);

-- Study sessions (QR code sessions)
CREATE TABLE study_sessions (
    session_id INT PRIMARY KEY AUTO_INCREMENT,
    class_id INT NOT NULL,
    teacher_id INT NOT NULL,
    session_name VARCHAR(100) NOT NULL,
    qr_code VARCHAR(255) UNIQUE NOT NULL,
    start_time DATETIME NOT NULL,
    end_time DATETIME NOT NULL,
    latitude DECIMAL(10, 8),
    longitude DECIMAL(11, 8),
    geofence_radius INT DEFAULT 100,
    status ENUM(
        'scheduled',
        'active',
        'completed',
        'cancelled'
    ) DEFAULT 'scheduled',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (class_id) REFERENCES classes (class_id) ON DELETE CASCADE,
    FOREIGN KEY (teacher_id) REFERENCES users (user_id) ON DELETE CASCADE,
    INDEX idx_class (class_id),
    INDEX idx_teacher (teacher_id),
    INDEX idx_status (status),
    INDEX idx_dates (start_time, end_time)
);

-- Attendance records
CREATE TABLE attendance (
    attendance_id INT PRIMARY KEY AUTO_INCREMENT,
    session_id INT NOT NULL,
    student_id INT NOT NULL,
    check_in_time DATETIME NOT NULL,
    latitude DECIMAL(10, 8),
    longitude DECIMAL(11, 8),
    distance_from_session DECIMAL(10, 2) COMMENT 'Distance in meters',
    device_info VARCHAR(255),
    status ENUM('present', 'late', 'absent') DEFAULT 'present',
    verified BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (session_id) REFERENCES study_sessions (session_id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES users (user_id) ON DELETE CASCADE,
    UNIQUE KEY unique_attendance (session_id, student_id),
    INDEX idx_session (session_id),
    INDEX idx_student (student_id),
    INDEX idx_status (status),
    INDEX idx_check_in (check_in_time)
);

-- System logs for data consistency
CREATE TABLE system_logs (
    log_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    action VARCHAR(100) NOT NULL,
    table_name VARCHAR(50),
    record_id INT,
    old_value TEXT,
    new_value TEXT,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users (user_id) ON DELETE SET NULL,
    INDEX idx_user (user_id),
    INDEX idx_action (action),
    INDEX idx_created (created_at)
);

-- Reports cache
CREATE TABLE reports_cache (
    cache_id INT PRIMARY KEY AUTO_INCREMENT,
    report_type VARCHAR(50) NOT NULL,
    parameters TEXT,
    data LONGTEXT,
    generated_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    expires_at DATETIME,
    FOREIGN KEY (generated_by) REFERENCES users (user_id) ON DELETE SET NULL,
    INDEX idx_type (report_type),
    INDEX idx_expires (expires_at)
);

-- Insert default super admin
INSERT INTO
    users (
        username,
        password,
        full_name,
        email,
        role
    )
VALUES (
        'admin',
        '$2y$10$VU8kHLLjVrQmL1vN5vQVk.XdVVPR5p8yYV8J.D7Yz8VzVqX5vJD5e',
        'System Administrator',
        'admin@school.com',
        'super_admin'
    ),
    (
        'teacher1',
        '$2y$10$0FBtgL9KqLTKiGLJ5Lq8GOwRlSE9u1XlDmqXPX2mEbZdG8Qz8YkFq',
        'John Teacher',
        'teacher@school.com',
        'teacher'
    ),
    (
        'student1',
        '$2y$10$b8HQOV5yDzQgDl2W4e3ZGeQcZ0GQlKcWkCqMBGdv0GvBcRHn7yI5a',
        'Jane Student',
        'student@school.com',
        'student'
    );

-- Sample class
INSERT INTO
    classes (
        class_name,
        class_code,
        teacher_id,
        location_name,
        latitude,
        longitude
    )
VALUES (
        'Mathematics 101',
        'MATH101',
        2,
        'Room 301',
        0.3476,
        32.5825
    );

-- Sample enrollment
INSERT INTO enrollments (student_id, class_id) VALUES (3, 1);
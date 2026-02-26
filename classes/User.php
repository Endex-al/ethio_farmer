<?php
/*
 * User Class: Handles user authentication and registration logic
 * Purpose: Final Year Graduation Project
 */
class User {
    private $conn;
    private $table = "users";

    // Constructor to inject Database connection
    public function __construct($db) {
        $this->conn = $db;
    }

    /**
     * Registers a new user into the database
     * @param array $data Text inputs from the form
     * @param array $files Uploaded file names
     */
    public function register($data, $files) {
        $query = "INSERT INTO " . $this->table . " 
                  (fullname, email, phone, password, region, location, role, plate_number, biz_license, land_license, digital_id) 
                  VALUES (:fullname, :email, :phone, :password, :region, :location, :role, :plate, :biz, :land, :did)";

        $stmt = $this->conn->prepare($query);

        // Security: Hash the password before saving
        $hashed_password = password_hash($data['password'], PASSWORD_DEFAULT);

        // Bind data parameters
        $stmt->bindParam(':fullname', $data['fullname']);
        $stmt->bindParam(':email', $data['email']);
        $stmt->bindParam(':phone', $data['phone']);
        $stmt->bindParam(':password', $hashed_password);
        $stmt->bindParam(':region', $data['region']);
        $stmt->bindParam(':location', $data['location']);
        $stmt->bindParam(':role', $data['role']);
        $stmt->bindParam(':plate', $data['plate_number']); // Will be null if not transporter
        $stmt->bindParam(':biz', $files['biz_license']);   // Will be null if not trader
        $stmt->bindParam(':land', $files['land_license']); // Optional for farmer
        $stmt->bindParam(':did', $files['digital_id']);   // Required for all

        if($stmt->execute()) {
            return true;
        }
        return false;
    }
}
?>
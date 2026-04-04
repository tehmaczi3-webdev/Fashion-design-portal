<?php
/**
 * AppointmentModel - Handles all appointment-related database operations
 * No HTML output - returns data only
 */

require_once __DIR__ . '/../config/database.php';

class AppointmentModel {
    
    /**
     * Create new appointment
     * @param array $data Appointment data
     * @return int|false Appointment ID or false on failure
     */
    public static function create($data) {
        try {
            $appointmentId = insertRecord('appointments', $data);
            return $appointmentId;
        } catch (PDOException $e) {
            error_log("AppointmentModel::create Error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get appointment by ID
     * @param int $id Appointment ID
     * @return array|null Appointment data with details
     */
    public static function getById($id) {
        try {
            return fetchOne("
                SELECT a.*, 
                       customer.name AS customer_name, customer.email AS customer_email, customer.phone AS customer_phone,
                       designer_user.name AS designer_name, designer_user.email AS designer_email,
                       d.location AS designer_location, d.specialty AS designer_specialty
                FROM appointments a
                JOIN users customer ON a.customer_id = customer.id
                JOIN designers d ON a.designer_id = d.id
                JOIN users designer_user ON d.user_id = designer_user.id
                WHERE a.id = ?
            ", [$id]);
        } catch (PDOException $e) {
            error_log("AppointmentModel::getById Error: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Get appointments by customer ID
     * @param int $customerId Customer ID
     * @param string $status Filter by status (optional)
     * @return array List of appointments
     */
    public static function getByCustomerId($customerId, $status = null) {
        try {
            $sql = "
                SELECT a.*, 
                       designer_user.name AS designer_name,
                       d.location AS designer_location, d.specialty AS designer_specialty
                FROM appointments a
                JOIN designers d ON a.designer_id = d.id
                JOIN users designer_user ON d.user_id = designer_user.id
                WHERE a.customer_id = ?
            ";
            $params = [$customerId];
            
            if ($status) {
                $sql .= " AND a.status = ?";
                $params[] = $status;
            }
            
            $sql .= " ORDER BY a.appointment_date DESC, a.appointment_time DESC";
            
            return fetchAll($sql, $params);
        } catch (PDOException $e) {
            error_log("AppointmentModel::getByCustomerId Error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get appointments by designer ID
     * @param int $designerId Designer ID
     * @param string $status Filter by status (optional)
     * @return array List of appointments
     */
    public static function getByDesignerId($designerId, $status = null) {
        try {
            $sql = "
                SELECT a.*, 
                       customer.name AS customer_name, customer.email AS customer_email, customer.phone AS customer_phone
                FROM appointments a
                JOIN users customer ON a.customer_id = customer.id
                WHERE a.designer_id = ?
            ";
            $params = [$designerId];
            
            if ($status) {
                $sql .= " AND a.status = ?";
                $params[] = $status;
            }
            
            $sql .= " ORDER BY a.appointment_date ASC, a.appointment_time ASC";
            
            return fetchAll($sql, $params);
        } catch (PDOException $e) {
            error_log("AppointmentModel::getByDesignerId Error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get all appointments
     * @param string $status Filter by status (optional)
     * @return array List of appointments
     */
    public static function getAll($status = null) {
        try {
            $sql = "
                SELECT a.*, 
                       customer.name AS customer_name, customer.email AS customer_email,
                       designer_user.name AS designer_name,
                       d.location AS designer_location, d.specialty AS designer_specialty
                FROM appointments a
                JOIN users customer ON a.customer_id = customer.id
                JOIN designers d ON a.designer_id = d.id
                JOIN users designer_user ON d.user_id = designer_user.id
                WHERE 1=1
            ";
            $params = [];
            
            if ($status) {
                $sql .= " AND a.status = ?";
                $params[] = $status;
            }
            
            $sql .= " ORDER BY a.appointment_date DESC, a.appointment_time DESC";
            
            return fetchAll($sql, $params);
        } catch (PDOException $e) {
            error_log("AppointmentModel::getAll Error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Update appointment status
     * @param int $id Appointment ID
     * @param string $status New status
     * @return bool Success status
     */
    public static function updateStatus($id, $status) {
        try {
            $affected = updateRecord('appointments', ['status' => $status], 'id = ?', [$id]);
            return $affected > 0;
        } catch (PDOException $e) {
            error_log("AppointmentModel::updateStatus Error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Update appointment
     * @param int $id Appointment ID
     * @param array $data Data to update
     * @return bool Success status
     */
    public static function update($id, $data) {
        try {
            $affected = updateRecord('appointments', $data, 'id = ?', [$id]);
            return $affected > 0;
        } catch (PDOException $e) {
            error_log("AppointmentModel::update Error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Delete appointment
     * @param int $id Appointment ID
     * @return bool Success status
     */
    public static function delete($id) {
        try {
            $affected = deleteRecord('appointments', 'id = ?', [$id]);
            return $affected > 0;
        } catch (PDOException $e) {
            error_log("AppointmentModel::delete Error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Count appointments
     * @param string $status Filter by status (optional)
     * @return int
     */
    public static function count($status = null) {
        try {
            if ($status) {
                return countRecords('appointments', 'status = ?', [$status]);
            }
            return countRecords('appointments');
        } catch (PDOException $e) {
            error_log("AppointmentModel::count Error: " . $e->getMessage());
            return 0;
        }
    }
    
    /**
     * Count appointments by designer
     * @param int $designerId Designer ID
     * @param string $status Filter by status (optional)
     * @return int
     */
    public static function countByDesigner($designerId, $status = null) {
        try {
            if ($status) {
                return countRecords('appointments', 'designer_id = ? AND status = ?', [$designerId, $status]);
            }
            return countRecords('appointments', 'designer_id = ?', [$designerId]);
        } catch (PDOException $e) {
            error_log("AppointmentModel::countByDesigner Error: " . $e->getMessage());
            return 0;
        }
    }
    
    /**
     * Count appointments by customer
     * @param int $customerId Customer ID
     * @param string $status Filter by status (optional)
     * @return int
     */
    public static function countByCustomer($customerId, $status = null) {
        try {
            if ($status) {
                return countRecords('appointments', 'customer_id = ? AND status = ?', [$customerId, $status]);
            }
            return countRecords('appointments', 'customer_id = ?', [$customerId]);
        } catch (PDOException $e) {
            error_log("AppointmentModel::countByCustomer Error: " . $e->getMessage());
            return 0;
        }
    }
    
    /**
     * Check if time slot is available
     * @param int $designerId Designer ID
     * @param string $date Date (Y-m-d)
     * @param string $time Time (H:i:s)
     * @return bool
     */
    public static function isTimeSlotAvailable($designerId, $date, $time) {
        try {
            $count = countRecords('appointments', 'designer_id = ? AND appointment_date = ? AND appointment_time = ? AND status != ?', [$designerId, $date, $time, 'cancelled']);
            return $count === 0;
        } catch (PDOException $e) {
            error_log("AppointmentModel::isTimeSlotAvailable Error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get upcoming appointments
     * @param int $limit Number of records
     * @return array
     */
    public static function getUpcoming($limit = 10) {
        try {
            return fetchAll("
                SELECT a.*, 
                       customer.name AS customer_name,
                       designer_user.name AS designer_name
                FROM appointments a
                JOIN users customer ON a.customer_id = customer.id
                JOIN designers d ON a.designer_id = d.id
                JOIN users designer_user ON d.user_id = designer_user.id
                WHERE a.appointment_date >= CURDATE() AND a.status IN ('pending', 'accepted')
                ORDER BY a.appointment_date ASC, a.appointment_time ASC
                LIMIT ?
            ", [$limit]);
        } catch (PDOException $e) {
            error_log("AppointmentModel::getUpcoming Error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get recent appointments
     * @param int $limit Number of records
     * @return array
     */
    public static function getRecent($limit = 10) {
        try {
            return fetchAll("
                SELECT a.id, a.appointment_date, a.appointment_time, a.status,
                       customer.name AS customer_name,
                       designer_user.name AS designer_name
                FROM appointments a
                JOIN users customer ON a.customer_id = customer.id
                JOIN designers d ON a.designer_id = d.id
                JOIN users designer_user ON d.user_id = designer_user.id
                ORDER BY a.appointment_date DESC, a.appointment_time DESC
                LIMIT ?
            ", [$limit]);
        } catch (PDOException $e) {
            error_log("AppointmentModel::getRecent Error: " . $e->getMessage());
            return [];
        }
    }
}
?>

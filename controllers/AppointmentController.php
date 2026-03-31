<?php
/**
 * AppointmentController - Handles appointment logic
 * No HTML output - returns JSON data only
 */

require_once __DIR__ . '/../models/AppointmentModel.php';
require_once __DIR__ . '/../models/NotificationModel.php';
require_once __DIR__ . '/../controllers/AuthController.php';

class AppointmentController {
    
    /**
     * Create new appointment
     * @param array $data Appointment data
     * @return array Response with success status and message
     */
    public static function create($data) {
        try {
            // Check authentication
            if (!AuthController::isLoggedIn()) {
                return ['success' => false, 'message' => 'Authentication required'];
            }
            
            $userId = AuthController::getUserId();
            
            // Validate required fields
            $required = ['designer_id', 'service_type', 'appointment_date', 'appointment_time'];
            foreach ($required as $field) {
                if (empty($data[$field])) {
                    return ['success' => false, 'message' => "Field '{$field}' is required"];
                }
            }
            
            // Validate date format
            $date = DateTime::createFromFormat('Y-m-d', $data['appointment_date']);
            if (!$date || $date->format('Y-m-d') !== $data['appointment_date']) {
                return ['success' => false, 'message' => 'Invalid date format'];
            }
            
            // Validate time format
            $time = DateTime::createFromFormat('H:i', $data['appointment_time']);
            if (!$time || $time->format('H:i') !== $data['appointment_time']) {
                return ['success' => false, 'message' => 'Invalid time format'];
            }
            
            // Check if time slot is available
            if (!AppointmentModel::isTimeSlotAvailable($data['designer_id'], $data['appointment_date'], $data['appointment_time'])) {
                return ['success' => false, 'message' => 'Time slot is not available'];
            }
            
            // Create appointment
            $appointmentData = [
                'customer_id' => $userId,
                'designer_id' => $data['designer_id'],
                'service_type' => $data['service_type'],
                'appointment_date' => $data['appointment_date'],
                'appointment_time' => $data['appointment_time'],
                'notes' => $data['notes'] ?? null,
                'status' => 'pending'
            ];
            
            // Add design_id if provided
            if (!empty($data['design_id'])) {
                $appointmentData['design_id'] = $data['design_id'];
            }
            
            $appointmentId = AppointmentModel::create($appointmentData);
            
            if (!$appointmentId) {
                return ['success' => false, 'message' => 'Failed to create appointment'];
            }
            
            // Create notification for designer
            $designer = DesignerModel::getById($data['designer_id']);
            if ($designer) {
                NotificationModel::create([
                    'user_id' => $designer['user_id'],
                    'message' => "New appointment request for {$data['appointment_date']} at {$data['appointment_time']}",
                    'notification_type' => 'new_request',
                    'reference_id' => $appointmentId
                ]);
            }
            
            return [
                'success' => true,
                'message' => 'Appointment created successfully',
                'appointment_id' => $appointmentId
            ];
            
        } catch (Exception $e) {
            error_log("AppointmentController::create Error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to create appointment'];
        }
    }
    
    /**
     * Get appointment by ID
     * @param int $id Appointment ID
     * @return array Response with appointment data
     */
    public static function getById($id) {
        try {
            if (!AuthController::isLoggedIn()) {
                return ['success' => false, 'message' => 'Authentication required'];
            }
            
            $appointment = AppointmentModel::getById($id);
            
            if (!$appointment) {
                return ['success' => false, 'message' => 'Appointment not found'];
            }
            
            return [
                'success' => true,
                'data' => $appointment
            ];
            
        } catch (Exception $e) {
            error_log("AppointmentController::getById Error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to get appointment'];
        }
    }
    
    /**
     * Get appointments for current user
     * @param string $status Filter by status (optional)
     * @return array Response with appointments list
     */
    public static function getMyAppointments($status = null) {
        try {
            if (!AuthController::isLoggedIn()) {
                return ['success' => false, 'message' => 'Authentication required'];
            }
            
            $userId = AuthController::getUserId();
            $role = AuthController::getUserRole();
            
            if ($role === 'customer') {
                $appointments = AppointmentModel::getByCustomerId($userId, $status);
            } elseif ($role === 'designer') {
                $designerId = $_SESSION['designer_id'] ?? null;
                if (!$designerId) {
                    return ['success' => false, 'message' => 'Designer profile not found'];
                }
                $appointments = AppointmentModel::getByDesignerId($designerId, $status);
            } else {
                return ['success' => false, 'message' => 'Invalid user role'];
            }
            
            return [
                'success' => true,
                'data' => $appointments
            ];
            
        } catch (Exception $e) {
            error_log("AppointmentController::getMyAppointments Error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to get appointments'];
        }
    }
    
    /**
     * Update appointment status
     * @param int $id Appointment ID
     * @param string $status New status
     * @return array Response with success status and message
     */
    public static function updateStatus($id, $status) {
        try {
            if (!AuthController::isLoggedIn()) {
                return ['success' => false, 'message' => 'Authentication required'];
            }
            
            $validStatuses = ['pending', 'accepted', 'rejected', 'completed', 'cancelled'];
            if (!in_array($status, $validStatuses)) {
                return ['success' => false, 'message' => 'Invalid status'];
            }
            
            $appointment = AppointmentModel::getById($id);
            if (!$appointment) {
                return ['success' => false, 'message' => 'Appointment not found'];
            }
            
            // Update status
            $updated = AppointmentModel::updateStatus($id, $status);
            
            if (!$updated) {
                return ['success' => false, 'message' => 'Failed to update status'];
            }
            
            // Create notification for customer
            $message = '';
            switch ($status) {
                case 'accepted':
                    $message = "Your appointment has been confirmed for {$appointment['appointment_date']} at {$appointment['appointment_time']}";
                    break;
                case 'rejected':
                    $message = "Your appointment request for {$appointment['appointment_date']} has been declined";
                    break;
                case 'completed':
                    $message = "Your appointment has been marked as completed";
                    break;
                case 'cancelled':
                    $message = "Your appointment has been cancelled";
                    break;
            }
            
            if ($message) {
                NotificationModel::create([
                    'user_id' => $appointment['customer_id'],
                    'message' => $message,
                    'notification_type' => "appointment_{$status}",
                    'reference_id' => $id
                ]);
            }
            
            return [
                'success' => true,
                'message' => 'Status updated successfully'
            ];
            
        } catch (Exception $e) {
            error_log("AppointmentController::updateStatus Error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to update status'];
        }
    }
    
    /**
     * Cancel appointment
     * @param int $id Appointment ID
     * @return array Response with success status and message
     */
    public static function cancel($id) {
        return self::updateStatus($id, 'cancelled');
    }
    
    /**
     * Accept appointment
     * @param int $id Appointment ID
     * @return array Response with success status and message
     */
    public static function accept($id) {
        return self::updateStatus($id, 'accepted');
    }
    
    /**
     * Reject appointment
     * @param int $id Appointment ID
     * @return array Response with success status and message
     */
    public static function reject($id) {
        return self::updateStatus($id, 'rejected');
    }
    
    /**
     * Complete appointment
     * @param int $id Appointment ID
     * @return array Response with success status and message
     */
    public static function complete($id) {
        return self::updateStatus($id, 'completed');
    }
    
    /**
     * Get appointment statistics
     * @return array Response with statistics
     */
    public static function getStats() {
        try {
            if (!AuthController::isLoggedIn()) {
                return ['success' => false, 'message' => 'Authentication required'];
            }
            
            $userId = AuthController::getUserId();
            $role = AuthController::getUserRole();
            
            if ($role === 'customer') {
                $total = AppointmentModel::countByCustomer($userId);
                $pending = AppointmentModel::countByCustomer($userId, 'pending');
                $accepted = AppointmentModel::countByCustomer($userId, 'accepted');
                $completed = AppointmentModel::countByCustomer($userId, 'completed');
            } elseif ($role === 'designer') {
                $designerId = $_SESSION['designer_id'] ?? null;
                if (!$designerId) {
                    return ['success' => false, 'message' => 'Designer profile not found'];
                }
                $total = AppointmentModel::countByDesigner($designerId);
                $pending = AppointmentModel::countByDesigner($designerId, 'pending');
                $accepted = AppointmentModel::countByDesigner($designerId, 'accepted');
                $completed = AppointmentModel::countByDesigner($designerId, 'completed');
            } else {
                return ['success' => false, 'message' => 'Invalid user role'];
            }
            
            return [
                'success' => true,
                'data' => [
                    'total' => $total,
                    'pending' => $pending,
                    'accepted' => $accepted,
                    'completed' => $completed
                ]
            ];
            
        } catch (Exception $e) {
            error_log("AppointmentController::getStats Error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to get statistics'];
        }
    }
}
?>

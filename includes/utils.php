<?php
require_once '../config.php';

function formatDate($date) {
    return date('d.m.Y H:i', strtotime($date));
}

function formatTime($time) {
    return date('H:i', strtotime($time));
}

function getCurrentUserId() {
    return isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
}

function getUserRole() {
    return isset($_SESSION['role']) ? $_SESSION['role'] : null;
}

function getAllConsultationTypes() {
    global $pdo;
    
    try {
        $pdo = getConnection();
        $stmt = $pdo->query("SELECT * FROM consultation_types ORDER BY name");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error fetching consultation types: " . $e->getMessage());
        return [];
    }
}

function getAvailableSlots($consultantId = null, $date = null) {
    global $pdo;
    
    try {
        $pdo = getConnection();
        
        $sql = "SELECT ts.*, ct.name as type_name, u.first_name, u.last_name 
                FROM time_slots ts
                JOIN consultation_types ct ON ts.consultation_type_id = ct.id
                JOIN users u ON ts.consultant_id = u.id
                WHERE ts.is_booked = 0";
        
        $params = [];
        
        if ($consultantId) {
            $sql .= " AND ts.consultant_id = :consultant_id";
            $params[':consultant_id'] = $consultantId;
        }
        
        if ($date) {
            $sql .= " AND DATE(ts.start_time) = :date";
            $params[':date'] = $date;
        }
        
        $sql .= " ORDER BY ts.start_time";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error fetching available slots: " . $e->getMessage());
        return [];
    }
}

function getMyAppointments($userId, $role) {
    global $pdo;
    
    try {
        $pdo = getConnection();
        
        if ($role === 'client') {
            $sql = "SELECT a.*, ct.name as type_name, u_consultant.first_name as consultant_first_name, 
                           u_consultant.last_name as consultant_last_name, ts.start_time
                    FROM appointments a
                    JOIN consultation_types ct ON a.consultation_type_id = ct.id
                    JOIN users u_consultant ON a.consultant_id = u_consultant.id
                    JOIN time_slots ts ON a.slot_id = ts.id
                    WHERE a.client_id = :user_id
                    ORDER BY a.appointment_date DESC";
        } elseif ($role === 'consultant') {
            $sql = "SELECT a.*, ct.name as type_name, u_client.first_name as client_first_name, 
                           u_client.last_name as client_last_name, ts.start_time
                    FROM appointments a
                    JOIN consultation_types ct ON a.consultation_type_id = ct.id
                    JOIN users u_client ON a.client_id = u_client.id
                    JOIN time_slots ts ON a.slot_id = ts.id
                    WHERE a.consultant_id = :user_id
                    ORDER BY a.appointment_date DESC";
        } else {
            // Admin can see all appointments
            $sql = "SELECT a.*, ct.name as type_name, 
                           u_client.first_name as client_first_name, u_client.last_name as client_last_name,
                           u_consultant.first_name as consultant_first_name, u_consultant.last_name as consultant_last_name,
                           ts.start_time
                    FROM appointments a
                    JOIN consultation_types ct ON a.consultation_type_id = ct.id
                    JOIN users u_client ON a.client_id = u_client.id
                    JOIN users u_consultant ON a.consultant_id = u_consultant.id
                    JOIN time_slots ts ON a.slot_id = ts.id
                    ORDER BY a.appointment_date DESC";
        }
        
        $stmt = $pdo->prepare($sql);
        
        if ($role === 'client' || $role === 'consultant') {
            $stmt->bindParam(':user_id', $userId);
        }
        
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error fetching appointments: " . $e->getMessage());
        return [];
    }
}

function bookSlot($slotId, $clientId) {
    global $pdo;
    
    try {
        $pdo = getConnection();
        
        // Start transaction
        $pdo->beginTransaction();
        
        // Check if slot is still available
        $checkStmt = $pdo->prepare("SELECT is_booked FROM time_slots WHERE id = :slot_id");
        $checkStmt->bindParam(':slot_id', $slotId);
        $checkStmt->execute();
        $slot = $checkStmt->fetch(PDO::FETCH_ASSOC);
        
        if ($slot && $slot['is_booked'] == 1) {
            throw new Exception("Slot is already booked");
        }
        
        // Get slot details
        $slotStmt = $pdo->prepare("
            SELECT ts.*, u.id as consultant_id, ts.consultation_type_id
            FROM time_slots ts
            JOIN users u ON ts.consultant_id = u.id
            WHERE ts.id = :slot_id
        ");
        $slotStmt->bindParam(':slot_id', $slotId);
        $slotStmt->execute();
        $slotDetails = $slotStmt->fetch(PDO::FETCH_ASSOC);
        
        // Book the slot
        $updateStmt = $pdo->prepare("UPDATE time_slots SET is_booked = 1, booked_by_client_id = :client_id WHERE id = :slot_id");
        $updateStmt->bindParam(':client_id', $clientId);
        $updateStmt->bindParam(':slot_id', $slotId);
        $updateStmt->execute();
        
        // Create appointment
        $appointmentStmt = $pdo->prepare("
            INSERT INTO appointments (client_id, consultant_id, consultation_type_id, slot_id, appointment_date, status)
            VALUES (:client_id, :consultant_id, :consultation_type_id, :slot_id, :appointment_date, 'scheduled')
        ");
        $appointmentStmt->bindParam(':client_id', $clientId);
        $appointmentStmt->bindParam(':consultant_id', $slotDetails['consultant_id']);
        $appointmentStmt->bindParam(':consultation_type_id', $slotDetails['consultation_type_id']);
        $appointmentStmt->bindParam(':slot_id', $slotId);
        $appointmentStmt->bindParam(':appointment_date', $slotDetails['start_time']);
        $appointmentStmt->execute();
        
        // Commit transaction
        $pdo->commit();
        
        return true;
    } catch (Exception $e) {
        // Rollback transaction
        if ($pdo->inTransaction()) {
            $pdo->rollback();
        }
        error_log("Error booking slot: " . $e->getMessage());
        return false;
    }
}

function createFreeSlot($consultantId, $consultationTypeId, $startTime, $endTime) {
    global $pdo;
    
    try {
        $pdo = getConnection();
        $stmt = $pdo->prepare("
            INSERT INTO time_slots (consultant_id, consultation_type_id, start_time, end_time, is_booked)
            VALUES (:consultant_id, :consultation_type_id, :start_time, :end_time, 0)
        ");
        $stmt->bindParam(':consultant_id', $consultantId);
        $stmt->bindParam(':consultation_type_id', $consultationTypeId);
        $stmt->bindParam(':start_time', $startTime);
        $stmt->bindParam(':end_time', $endTime);
        $stmt->execute();
        
        return true;
    } catch (PDOException $e) {
        error_log("Error creating free slot: " . $e->getMessage());
        return false;
    }
}

function cancelAppointment($appointmentId, $userId, $role) {
    global $pdo;
    
    try {
        $pdo = getConnection();
        
        // Check if user has permission to cancel this appointment
        $checkStmt = $pdo->prepare("
            SELECT a.*, ts.id as slot_id
            FROM appointments a
            JOIN time_slots ts ON a.slot_id = ts.id
            WHERE a.id = :appointment_id
        ");
        $checkStmt->bindParam(':appointment_id', $appointmentId);
        $checkStmt->execute();
        $appointment = $checkStmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$appointment) {
            return false;
        }
        
        // Only client can cancel their own appointment, admin can cancel any
        if ($role !== 'admin' && 
            (($role === 'client' && $appointment['client_id'] != $userId) || 
             ($role === 'consultant' && $appointment['consultant_id'] != $userId))) {
            return false;
        }
        
        // Start transaction
        $pdo->beginTransaction();
        
        // Update appointment status
        $updateApptStmt = $pdo->prepare("UPDATE appointments SET status = 'cancelled' WHERE id = :appointment_id");
        $updateApptStmt->bindParam(':appointment_id', $appointmentId);
        $updateApptStmt->execute();
        
        // Free up the slot
        $updateSlotStmt = $pdo->prepare("UPDATE time_slots SET is_booked = 0, booked_by_client_id = NULL WHERE id = :slot_id");
        $updateSlotStmt->bindParam(':slot_id', $appointment['slot_id']);
        $updateSlotStmt->execute();
        
        // Commit transaction
        $pdo->commit();
        
        return true;
    } catch (Exception $e) {
        // Rollback transaction
        if ($pdo->inTransaction()) {
            $pdo->rollback();
        }
        error_log("Error cancelling appointment: " . $e->getMessage());
        return false;
    }
}
?>
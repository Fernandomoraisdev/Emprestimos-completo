<?php

namespace App\Models;

use App\Config\Database;
use PDO;

class Client
{
    private $db;
    
    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }
    
    public function create($data)
    {
        $stmt = $this->db->prepare("
            INSERT INTO clients (full_name, phone, address, referrer_name, notes) 
            VALUES (?, ?, ?, ?, ?)
        ");
        
        return $stmt->execute([
            $data['full_name'],
            $data['phone'],
            $data['address'],
            $data['referrer_name'] ?? null,
            $data['notes'] ?? null
        ]);
    }
    
    public function findById($id)
    {
        $stmt = $this->db->prepare("
            SELECT * FROM clients WHERE id = ?
        ");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }
    
    public function update($id, $data)
    {
        $stmt = $this->db->prepare("
            UPDATE clients 
            SET full_name = ?, phone = ?, address = ?, referrer_name = ?, notes = ?, updated_at = CURRENT_TIMESTAMP
            WHERE id = ?
        ");
        
        return $stmt->execute([
            $data['full_name'],
            $data['phone'],
            $data['address'],
            $data['referrer_name'] ?? null,
            $data['notes'] ?? null,
            $id
        ]);
    }
    
    public function delete($id)
    {
        $stmt = $this->db->prepare("DELETE FROM clients WHERE id = ?");
        return $stmt->execute([$id]);
    }
    
    public function getAll($search = '', $limit = 50, $offset = 0)
    {
        $sql = "
            SELECT c.*, 
                   COUNT(l.id) as total_loans,
                   COALESCE(SUM(l.amount), 0) as total_borrowed,
                   COALESCE(SUM(CASE WHEN l.status = 'em_aberto' THEN l.amount_with_interest ELSE 0 END), 0) as total_pending
            FROM clients c
            LEFT JOIN loans l ON c.id = l.client_id
        ";
        
        $params = [];
        
        if (!empty($search)) {
            $sql .= " WHERE c.full_name LIKE ? OR c.phone LIKE ?";
            $searchTerm = "%$search%";
            $params = [$searchTerm, $searchTerm];
        }
        
        $sql .= " GROUP BY c.id ORDER BY c.created_at DESC LIMIT ? OFFSET ?";
        $params[] = $limit;
        $params[] = $offset;
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
    
    public function getCount($search = '')
    {
        $sql = "SELECT COUNT(*) FROM clients";
        $params = [];
        
        if (!empty($search)) {
            $sql .= " WHERE full_name LIKE ? OR phone LIKE ?";
            $searchTerm = "%$search%";
            $params = [$searchTerm, $searchTerm];
        }
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchColumn();
    }
    
    public function getClientWithLoans($id)
    {
        // Buscar dados do cliente
        $client = $this->findById($id);
        if (!$client) {
            return null;
        }
        
        // Buscar empréstimos do cliente
        $stmt = $this->db->prepare("
            SELECT l.*, 
                   CASE 
                       WHEN l.due_date < DATE('now') AND l.status = 'em_aberto' 
                       THEN (julianday('now') - julianday(l.due_date)) * l.daily_fine
                       ELSE 0 
                   END as fine_amount,
                   CASE 
                       WHEN l.due_date < DATE('now') AND l.status = 'em_aberto' 
                       THEN l.amount_with_interest + ((julianday('now') - julianday(l.due_date)) * l.daily_fine)
                       ELSE l.amount_with_interest 
                   END as total_amount_due
            FROM loans l 
            WHERE l.client_id = ? 
            ORDER BY l.created_at DESC
        ");
        $stmt->execute([$id]);
        $loans = $stmt->fetchAll();
        
        $client['loans'] = $loans;
        return $client;
    }
    
    public function getClientSummary($id)
    {
        $stmt = $this->db->prepare("
            SELECT 
                COUNT(l.id) as total_loans,
                COALESCE(SUM(l.amount), 0) as total_borrowed,
                COALESCE(SUM(CASE WHEN l.status = 'em_aberto' THEN l.amount_with_interest ELSE 0 END), 0) as total_pending,
                COALESCE(SUM(CASE WHEN l.status = 'quitado' THEN l.amount_with_interest ELSE 0 END), 0) as total_paid
            FROM loans l 
            WHERE l.client_id = ?
        ");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }
}


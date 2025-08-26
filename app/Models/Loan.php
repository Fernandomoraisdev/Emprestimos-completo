<?php

namespace App\Models;

use App\Config\Database;
use App\Config\Config;
use Carbon\Carbon;
use PDO;

class Loan
{
    private $db;
    
    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }
    
    public function create($data)
    {
        $interestRate = Config::getInterestRate();
        $defaultTermDays = Config::getDefaultLoanTermDays();
        $dailyFine = Config::getDailyFine();
        
        // Calcular valor com juros
        $amount = (float) $data['amount'];
        $amountWithInterest = $amount + ($amount * ($interestRate / 100));
        
        // Calcular data de vencimento
        $loanDate = $data['loan_date'] ?? date('Y-m-d');
        $dueDate = Carbon::parse($loanDate)->addDays($defaultTermDays)->format('Y-m-d');
        
        $stmt = $this->db->prepare("
            INSERT INTO loans (
                client_id, amount, interest_rate, amount_with_interest, 
                loan_date, due_date, status, daily_fine
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        return $stmt->execute([
            $data['client_id'],
            $amount,
            $interestRate,
            $amountWithInterest,
            $loanDate,
            $dueDate,
            'em_aberto',
            $dailyFine
        ]);
    }
    
    public function findById($id)
    {
        $stmt = $this->db->prepare("
            SELECT l.*, c.full_name as client_name, c.phone as client_phone
            FROM loans l
            JOIN clients c ON l.client_id = c.id
            WHERE l.id = ?
        ");
        $stmt->execute([$id]);
        $loan = $stmt->fetch();
        
        if ($loan) {
            $loan = $this->calculateCurrentAmounts($loan);
        }
        
        return $loan;
    }
    
    public function update($id, $data)
    {
        $stmt = $this->db->prepare("
            UPDATE loans 
            SET status = ?, updated_at = CURRENT_TIMESTAMP
            WHERE id = ?
        ");
        
        return $stmt->execute([$data['status'], $id]);
    }
    
    public function getAll($filters = [], $limit = 50, $offset = 0)
    {
        $sql = "
            SELECT l.*, c.full_name as client_name, c.phone as client_phone
            FROM loans l
            JOIN clients c ON l.client_id = c.id
        ";
        
        $conditions = [];
        $params = [];
        
        if (!empty($filters['client_id'])) {
            $conditions[] = "l.client_id = ?";
            $params[] = $filters['client_id'];
        }
        
        if (!empty($filters['status'])) {
            $conditions[] = "l.status = ?";
            $params[] = $filters['status'];
        }
        
        if (!empty($filters['search'])) {
            $conditions[] = "c.full_name LIKE ?";
            $params[] = "%{$filters['search']}%";
        }
        
        if (!empty($filters['overdue'])) {
            $conditions[] = "l.due_date < DATE('now') AND l.status = 'em_aberto'";
        }
        
        if (!empty($conditions)) {
            $sql .= " WHERE " . implode(" AND ", $conditions);
        }
        
        $sql .= " ORDER BY l.created_at DESC LIMIT ? OFFSET ?";
        $params[] = $limit;
        $params[] = $offset;
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $loans = $stmt->fetchAll();
        
        // Calcular valores atuais para cada empréstimo
        foreach ($loans as &$loan) {
            $loan = $this->calculateCurrentAmounts($loan);
        }
        
        return $loans;
    }
    
    public function getCount($filters = [])
    {
        $sql = "
            SELECT COUNT(*)
            FROM loans l
            JOIN clients c ON l.client_id = c.id
        ";
        
        $conditions = [];
        $params = [];
        
        if (!empty($filters['client_id'])) {
            $conditions[] = "l.client_id = ?";
            $params[] = $filters['client_id'];
        }
        
        if (!empty($filters['status'])) {
            $conditions[] = "l.status = ?";
            $params[] = $filters['status'];
        }
        
        if (!empty($filters['search'])) {
            $conditions[] = "c.full_name LIKE ?";
            $params[] = "%{$filters['search']}%";
        }
        
        if (!empty($filters['overdue'])) {
            $conditions[] = "l.due_date < DATE('now') AND l.status = 'em_aberto'";
        }
        
        if (!empty($conditions)) {
            $sql .= " WHERE " . implode(" AND ", $conditions);
        }
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchColumn();
    }
    
    public function calculateCurrentAmounts($loan)
    {
        $loan['delay_days'] = 0;
        $loan['fine_amount'] = 0;
        $loan['total_amount_due'] = $loan['amount_with_interest'];
        
        // Calcular multa por atraso se necessário
        if ($loan['status'] === 'em_aberto' && $loan['due_date'] < date('Y-m-d')) {
            $dueDate = Carbon::parse($loan['due_date']);
            $now = Carbon::now();
            $loan['delay_days'] = $now->diffInDays($dueDate);
            $loan['fine_amount'] = $loan['delay_days'] * $loan['daily_fine'];
            $loan['total_amount_due'] = $loan['amount_with_interest'] + $loan['fine_amount'];
        }
        
        return $loan;
    }
    
    public function markPayment($loanId, $paymentType, $amount, $notes = '')
    {
        $this->db->beginTransaction();
        
        try {
            // Registrar pagamento
            $stmt = $this->db->prepare("
                INSERT INTO payments (loan_id, payment_type, amount, notes)
                VALUES (?, ?, ?, ?)
            ");
            $stmt->execute([$loanId, $paymentType, $amount, $notes]);
            
            // Atualizar status do empréstimo
            $newStatus = $paymentType === 'total' ? 'quitado' : 'juros_pagos';
            $stmt = $this->db->prepare("
                UPDATE loans 
                SET status = ?, updated_at = CURRENT_TIMESTAMP
                WHERE id = ?
            ");
            $stmt->execute([$newStatus, $loanId]);
            
            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollBack();
            return false;
        }
    }
    
    public function getPayments($loanId)
    {
        $stmt = $this->db->prepare("
            SELECT * FROM payments 
            WHERE loan_id = ? 
            ORDER BY payment_date DESC
        ");
        $stmt->execute([$loanId]);
        return $stmt->fetchAll();
    }
    
    public function getFinancialSummary()
    {
        $stmt = $this->db->prepare("
            SELECT 
                COUNT(*) as total_loans,
                COALESCE(SUM(amount), 0) as total_lent,
                COALESCE(SUM(amount_with_interest), 0) as total_with_interest,
                COALESCE(SUM(CASE WHEN status = 'em_aberto' THEN amount_with_interest ELSE 0 END), 0) as total_pending,
                COALESCE(SUM(CASE WHEN status = 'quitado' THEN amount_with_interest ELSE 0 END), 0) as total_paid,
                COALESCE(SUM(CASE WHEN status = 'juros_pagos' THEN amount * (interest_rate / 100) ELSE 0 END), 0) as total_interest_paid
            FROM loans
        ");
        $stmt->execute();
        $summary = $stmt->fetch();
        
        // Calcular multas em aberto
        $stmt = $this->db->prepare("
            SELECT 
                COALESCE(SUM(
                    CASE 
                        WHEN due_date < DATE('now') AND status = 'em_aberto' 
                        THEN (julianday('now') - julianday(due_date)) * daily_fine
                        ELSE 0 
                    END
                ), 0) as total_fines
            FROM loans
        ");
        $stmt->execute();
        $fines = $stmt->fetch();
        
        $summary['total_fines'] = $fines['total_fines'];
        $summary['total_to_receive'] = $summary['total_pending'] + $summary['total_fines'];
        
        return $summary;
    }
    
    public function getOverdueLoans()
    {
        return $this->getAll(['overdue' => true]);
    }
    
    public function getLoansDueToday()
    {
        $stmt = $this->db->prepare("
            SELECT l.*, c.full_name as client_name, c.phone as client_phone
            FROM loans l
            JOIN clients c ON l.client_id = c.id
            WHERE l.due_date = DATE('now') AND l.status = 'em_aberto'
            ORDER BY c.full_name
        ");
        $stmt->execute();
        $loans = $stmt->fetchAll();
        
        foreach ($loans as &$loan) {
            $loan = $this->calculateCurrentAmounts($loan);
        }
        
        return $loans;
    }
}


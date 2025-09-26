<?php
/**
 * Classe de gestion des devises
 * Système de Gestion Scolaire - Tanga
 */

class Currency {
    private $db;
    
    public function __construct() {
        $this->db = new Database();
    }
    
    /**
     * Créer une devise
     */
    public function createCurrency($data) {
        $currencyId = generateUID();
        
        $this->db->query("
            INSERT INTO currencies (
                currency_id, currency_code, currency_name, symbol, is_primary,
                decimal_places, is_active
            ) VALUES (?, ?, ?, ?, ?, ?, ?)
        ", [
            $currencyId,
            $data['currency_code'],
            $data['currency_name'],
            $data['symbol'] ?? $data['currency_code'],
            $data['is_primary'] ?? false,
            $data['decimal_places'] ?? 2,
            $data['is_active'] ?? true
        ]);
        
        return $currencyId;
    }
    
    /**
     * Récupérer toutes les devises
     */
    public function getCurrencies() {
        return $this->db->fetchAll("
            SELECT * FROM currencies 
            WHERE is_active = TRUE 
            ORDER BY is_primary DESC, currency_name
        ");
    }
    
    /**
     * Récupérer la devise principale
     */
    public function getPrimaryCurrency() {
        return $this->db->fetchOne("
            SELECT * FROM currencies 
            WHERE is_primary = TRUE AND is_active = TRUE
            LIMIT 1
        ");
    }
    
    /**
     * Créer un taux de change
     */
    public function createExchangeRate($data) {
        $rateId = generateUID();
        
        $this->db->query("
            INSERT INTO currency_rates (
                rate_id, from_currency_id, to_currency_id, exchange_rate,
                effective_date, is_active
            ) VALUES (?, ?, ?, ?, ?, ?)
        ", [
            $rateId,
            $data['from_currency_id'],
            $data['to_currency_id'],
            $data['exchange_rate'],
            $data['effective_date'] ?? date('Y-m-d'),
            $data['is_active'] ?? true
        ]);
        
        return $rateId;
    }
    
    /**
     * Récupérer le taux de change actuel
     */
    public function getExchangeRate($fromCurrencyId, $toCurrencyId) {
        return $this->db->fetchOne("
            SELECT * FROM currency_rates 
            WHERE from_currency_id = ? AND to_currency_id = ? 
            AND is_active = TRUE
            ORDER BY effective_date DESC 
            LIMIT 1
        ", [$fromCurrencyId, $toCurrencyId]);
    }
    
    /**
     * Récupérer tous les taux de change
     */
    public function getExchangeRates() {
        return $this->db->fetchAll("
            SELECT cr.*, 
                   fc.currency_code as from_currency_code, fc.currency_name as from_currency_name,
                   tc.currency_code as to_currency_code, tc.currency_name as to_currency_name
            FROM currency_rates cr
            JOIN currencies fc ON cr.from_currency_id = fc.currency_id
            JOIN currencies tc ON cr.to_currency_id = tc.currency_id
            WHERE cr.is_active = TRUE
            ORDER BY cr.effective_date DESC
        ");
    }
    
    /**
     * Convertir un montant
     */
    public function convertAmount($amount, $fromCurrencyId, $toCurrencyId) {
        if ($fromCurrencyId == $toCurrencyId) {
            return $amount;
        }
        
        $rate = $this->getExchangeRate($fromCurrencyId, $toCurrencyId);
        if (!$rate) {
            throw new Exception("Taux de change non trouvé pour {$fromCurrencyId} vers {$toCurrencyId}");
        }
        
        return $amount * $rate['exchange_rate'];
    }
    
    /**
     * Formater un montant selon la devise
     */
    public function formatAmount($amount, $currencyId) {
        $currency = $this->db->fetchOne("
            SELECT * FROM currencies WHERE currency_id = ?
        ", [$currencyId]);
        
        if (!$currency) {
            return number_format($amount, 2);
        }
        
        $formatted = number_format($amount, $currency['decimal_places']);
        
        if ($currency['symbol']) {
            return $currency['symbol'] . ' ' . $formatted;
        }
        
        return $formatted . ' ' . $currency['currency_code'];
    }
    
    /**
     * Récupérer les statistiques des devises
     */
    public function getCurrencyStatistics() {
        $stats = [];
        
        try {
            // Montants totaux par devise
            $result = $this->db->fetchAll("
                SELECT c.currency_code, c.currency_name, c.symbol,
                       SUM(p.amount_paid) as total_payments,
                       COUNT(p.payment_id) as payments_count
                FROM currencies c
                LEFT JOIN payments p ON c.currency_id = p.currency_id
                WHERE c.is_active = TRUE
                GROUP BY c.currency_id, c.currency_code, c.currency_name, c.symbol
                ORDER BY total_payments DESC
            ");
            $stats['by_currency'] = $result;
            
            // Devise principale
            $primary = $this->getPrimaryCurrency();
            $stats['primary_currency'] = $primary;
            
        } catch (Exception $e) {
            logMessage('error', 'Erreur statistiques devises: ' . $e->getMessage());
        }
        
        return $stats;
    }
}

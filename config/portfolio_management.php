<?php
/**
 * Cryptocurrency Portfolio Management System
 * Advanced portfolio tracking, analytics, and management tools
 */

class PortfolioManager {
    private $db;
    private $supportedCryptos = ['BTC', 'ETH', 'USDT', 'BNB', 'ADA', 'DOT', 'SOL', 'MATIC', 'AVAX', 'LINK'];
    private $exchanges = ['binance', 'coinbase', 'kraken', 'kucoin', 'huobi'];
    
    public function __construct($database) {
        $this->db = $database;
    }
    
    /**
     * Create new portfolio
     */
    public function createPortfolio($userId, $portfolioData) {
        try {
            $sql = "INSERT INTO crypto_portfolios 
                    (user_id, name, description, strategy, risk_level, 
                     initial_balance, target_return, created_at) 
                    VALUES (:user_id, :name, :description, :strategy, :risk_level, 
                           :initial_balance, :target_return, NOW())";
            
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':user_id', $userId);
            $stmt->bindParam(':name', $portfolioData['name']);
            $stmt->bindParam(':description', $portfolioData['description'] ?? '');
            $stmt->bindParam(':strategy', $portfolioData['strategy'] ?? 'balanced');
            $stmt->bindParam(':risk_level', $portfolioData['riskLevel'] ?? 'medium');
            $stmt->bindParam(':initial_balance', $portfolioData['initialBalance'] ?? 0);
            $stmt->bindParam(':target_return', $portfolioData['targetReturn'] ?? 0);
            
            $stmt->execute();
            
            $portfolioId = $this->db->lastInsertId();
            
            return [
                'success' => true,
                'portfolio_id' => $portfolioId,
                'message' => 'Portfolio created successfully'
            ];
            
        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
    
    /**
     * Add cryptocurrency to portfolio
     */
    public function addCryptoToPortfolio($portfolioId, $cryptoData) {
        try {
            $sql = "INSERT INTO portfolio_holdings 
                    (portfolio_id, crypto_symbol, quantity, average_buy_price, 
                     buy_date, exchange, wallet_address, created_at) 
                    VALUES (:portfolio_id, :crypto_symbol, :quantity, :average_buy_price, 
                           :buy_date, :exchange, :wallet_address, NOW())";
            
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':portfolio_id', $portfolioId);
            $stmt->bindParam(':crypto_symbol', $cryptoData['symbol']);
            $stmt->bindParam(':quantity', $cryptoData['quantity']);
            $stmt->bindParam(':average_buy_price', $cryptoData['averageBuyPrice']);
            $stmt->bindParam(':buy_date', $cryptoData['buyDate'] ?? date('Y-m-d'));
            $stmt->bindParam(':exchange', $cryptoData['exchange'] ?? 'manual');
            $stmt->bindParam(':wallet_address', $cryptoData['walletAddress'] ?? '');
            
            $stmt->execute();
            
            return [
                'success' => true,
                'holding_id' => $this->db->lastInsertId(),
                'message' => 'Cryptocurrency added to portfolio'
            ];
            
        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
    
    /**
     * Get comprehensive portfolio analysis
     */
    public function getPortfolioAnalysis($portfolioId) {
        // Get portfolio holdings
        $sql = "SELECT ph.*, c.current_price, c.price_change_24h, c.market_cap
                FROM portfolio_holdings ph
                LEFT JOIN crypto_prices c ON ph.crypto_symbol = c.symbol
                WHERE ph.portfolio_id = :portfolio_id";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':portfolio_id', $portfolioId);
        $stmt->execute();
        
        $holdings = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (empty($holdings)) {
            return ['success' => false, 'error' => 'Portfolio not found or empty'];
        }
        
        // Calculate portfolio metrics
        $totalValue = 0;
        $totalCost = 0;
        $totalUnrealizedPnL = 0;
        $holdingsData = [];
        
        foreach ($holdings as $holding) {
            $currentValue = $holding['quantity'] * $holding['current_price'];
            $cost = $holding['quantity'] * $holding['average_buy_price'];
            $unrealizedPnL = $currentValue - $cost;
            $unrealizedPnLPercentage = $cost > 0 ? ($unrealizedPnL / $cost) * 100 : 0;
            
            $totalValue += $currentValue;
            $totalCost += $cost;
            $totalUnrealizedPnL += $unrealizedPnL;
            
            $holdingsData[] = [
                'symbol' => $holding['crypto_symbol'],
                'quantity' => $holding['quantity'],
                'average_buy_price' => $holding['average_buy_price'],
                'current_price' => $holding['current_price'],
                'current_value' => $currentValue,
                'cost_basis' => $cost,
                'unrealized_pnl' => $unrealizedPnL,
                'unrealized_pnl_percentage' => $unrealizedPnLPercentage,
                'price_change_24h' => $holding['price_change_24h'],
                'market_cap' => $holding['market_cap'],
                'weight_percentage' => 0, // Will calculate after total
                'buy_date' => $holding['buy_date'],
                'exchange' => $holding['exchange']
            ];
        }
        
        // Calculate weight percentages
        foreach ($holdingsData as &$holding) {
            $holding['weight_percentage'] = $totalValue > 0 ? ($holding['current_value'] / $totalValue) * 100 : 0;
        }
        
        // Portfolio performance metrics
        $totalReturn = $totalCost > 0 ? (($totalValue - $totalCost) / $totalCost) * 100 : 0;
        
        return [
            'success' => true,
            'portfolio_summary' => [
                'total_value' => $totalValue,
                'total_cost_basis' => $totalCost,
                'total_unrealized_pnl' => $totalUnrealizedPnL,
                'total_return_percentage' => $totalReturn,
                'number_of_holdings' => count($holdingsData),
                'last_updated' => date('Y-m-d H:i:s')
            ],
            'holdings' => $holdingsData,
            'performance_analysis' => $this->analyzePerformance($portfolioId, $totalValue),
            'risk_analysis' => $this->analyzeRisk($holdingsData),
            'allocation_analysis' => $this->analyzeAllocation($holdingsData),
            'recommendations' => $this->generateRecommendations($holdingsData)
        ];
    }
    
    /**
     * Get portfolio performance over time
     */
    public function getPortfolioPerformance($portfolioId, $timeframe = '30d') {
        $days = $this->convertTimeframeToDays($timeframe);
        
        // Get historical portfolio values
        $sql = "SELECT DATE(created_at) as date, SUM(quantity * price) as value
                FROM portfolio_snapshots
                WHERE portfolio_id = :portfolio_id 
                AND created_at >= DATE_SUB(NOW(), INTERVAL :days DAY)
                GROUP BY DATE(created_at)
                ORDER BY date";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':portfolio_id', $portfolioId);
        $stmt->bindParam(':days', $days);
        $stmt->execute();
        
        $historicalData = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Calculate performance metrics
        if (empty($historicalData)) {
            return ['success' => false, 'error' => 'No historical data available'];
        }
        
        $firstValue = $historicalData[0]['value'];
        $lastValue = end($historicalData)['value'];
        $totalReturn = (($lastValue - $firstValue) / $firstValue) * 100;
        
        // Calculate volatility
        $returns = [];
        for ($i = 1; $i < count($historicalData); $i++) {
            $dailyReturn = (($historicalData[$i]['value'] - $historicalData[$i-1]['value']) / $historicalData[$i-1]['value']) * 100;
            $returns[] = $dailyReturn;
        }
        
        $volatility = $this->calculateVolatility($returns);
        
        return [
            'success' => true,
            'timeframe' => $timeframe,
            'starting_value' => $firstValue,
            'ending_value' => $lastValue,
            'total_return' => $totalReturn,
            'volatility' => $volatility,
            'sharpe_ratio' => $this->calculateSharpeRatio($totalReturn, $volatility),
            'max_drawdown' => $this->calculateMaxDrawdown($historicalData),
            'daily_data' => $historicalData
        ];
    }
    
    /**
     * Rebalance portfolio
     */
    public function rebalancePortfolio($portfolioId, $targetAllocations) {
        try {
            // Get current holdings
            $currentAnalysis = $this->getPortfolioAnalysis($portfolioId);
            
            if (!$currentAnalysis['success']) {
                return $currentAnalysis;
            }
            
            $currentHoldings = $currentAnalysis['holdings'];
            $totalValue = $currentAnalysis['portfolio_summary']['total_value'];
            
            $rebalancingActions = [];
            
            foreach ($targetAllocations as $symbol => $targetPercentage) {
                $targetValue = ($targetPercentage / 100) * $totalValue;
                
                // Find current holding
                $currentHolding = null;
                foreach ($currentHoldings as $holding) {
                    if ($holding['symbol'] === $symbol) {
                        $currentHolding = $holding;
                        break;
                    }
                }
                
                if ($currentHolding) {
                    $currentValue = $currentHolding['current_value'];
                    $difference = $targetValue - $currentValue;
                    $action = $difference > 0 ? 'buy' : 'sell';
                    $amount = abs($difference);
                    
                    if ($amount > 0.01 * $totalValue) { // Only rebalance if difference > 1%
                        $rebalancingActions[] = [
                            'symbol' => $symbol,
                            'action' => $action,
                            'amount' => $amount,
                            'quantity' => $amount / $currentHolding['current_price'],
                            'current_allocation' => $currentHolding['weight_percentage'],
                            'target_allocation' => $targetPercentage,
                            'difference' => $difference
                        ];
                    }
                } else {
                    // New holding to add
                    $rebalancingActions[] = [
                        'symbol' => $symbol,
                        'action' => 'buy',
                        'amount' => $targetValue,
                        'quantity' => $targetValue / $this->getCurrentPrice($symbol),
                        'current_allocation' => 0,
                        'target_allocation' => $targetPercentage,
                        'difference' => $targetValue
                    ];
                }
            }
            
            // Store rebalancing plan
            $this->storeRebalancingPlan($portfolioId, $rebalancingActions);
            
            return [
                'success' => true,
                'rebalancing_actions' => $rebalancingActions,
                'total_transactions' => count($rebalancingActions),
                'estimated_cost' => $this->estimateRebalancingCost($rebalancingActions)
            ];
            
        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
    
    /**
     * Generate portfolio recommendations
     */
    public function generatePortfolioRecommendations($portfolioId) {
        $analysis = $this->getPortfolioAnalysis($portfolioId);
        
        if (!$analysis['success']) {
            return $analysis;
        }
        
        $recommendations = [];
        $holdings = $analysis['holdings'];
        $riskAnalysis = $analysis['risk_analysis'];
        
        // Diversification recommendations
        if (count($holdings) < 5) {
            $recommendations[] = [
                'type' => 'diversification',
                'priority' => 'high',
                'title' => 'Increase Portfolio Diversification',
                'description' => 'Consider adding more cryptocurrencies to reduce concentration risk',
                'actions' => [
                    'Add large-cap cryptocurrencies (ETH, BNB)',
                    'Consider stablecoins for stability',
                    'Explore emerging DeFi tokens'
                ]
            ];
        }
        
        // Risk management recommendations
        if ($riskAnalysis['concentration_risk'] > 40) {
            $recommendations[] = [
                'type' => 'risk_management',
                'priority' => 'high',
                'title' => 'High Concentration Risk Detected',
                'description' => 'Your portfolio is heavily concentrated in few assets',
                'actions' => [
                    'Reduce position in largest holdings',
                    'Reallocate to other promising assets',
                    'Consider stop-loss orders'
                ]
            ];
        }
        
        // Performance optimization
        $underperformingAssets = array_filter($holdings, fn($h) => $h['unrealized_pnl_percentage'] < -20);
        if (!empty($underperformingAssets)) {
            $recommendations[] = [
                'type' => 'performance',
                'priority' => 'medium',
                'title' => 'Review Underperforming Assets',
                'description' => 'Some assets are significantly underperforming',
                'actions' => [
                    'Review fundamentals of underperforming assets',
                    'Consider tax-loss harvesting',
                    'Reallocate to better performing assets'
                ]
            ];
        }
        
        return [
            'success' => true,
            'recommendations' => $recommendations,
            'generated_at' => date('Y-m-d H:i:s')
        ];
    }
    
    /**
     * Analyze portfolio performance
     */
    private function analyzePerformance($portfolioId, $totalValue) {
        // Get recent performance data
        $sql = "SELECT 
                   AVG(daily_return) as avg_daily_return,
                   STDDEV(daily_return) as volatility,
                   MAX(daily_return) as best_day,
                   MIN(daily_return) as worst_day
                FROM portfolio_daily_performance
                WHERE portfolio_id = :portfolio_id
                AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':portfolio_id', $portfolioId);
        $stmt->execute();
        
        $performance = $stmt->fetch(PDO::FETCH_ASSOC);
        
        return [
            'avg_daily_return' => $performance['avg_daily_return'] ?? 0,
            'volatility' => $performance['volatility'] ?? 0,
            'best_day' => $performance['best_day'] ?? 0,
            'worst_day' => $performance['worst_day'] ?? 0,
            'sharpe_ratio' => $this->calculateSharpeRatio($performance['avg_daily_return'] ?? 0, $performance['volatility'] ?? 0),
            'beta' => $this->calculateBeta($portfolioId),
            'alpha' => $this->calculateAlpha($portfolioId)
        ];
    }
    
    /**
     * Analyze portfolio risk
     */
    private function analyzeRisk($holdings) {
        $totalValue = array_sum(array_column($holdings, 'current_value'));
        
        // Calculate concentration risk
        $maxWeight = max(array_column($holdings, 'weight_percentage'));
        $concentrationRisk = $maxWeight;
        
        // Calculate portfolio beta (weighted average)
        $portfolioBeta = 0;
        foreach ($holdings as $holding) {
            $assetBeta = $this->getAssetBeta($holding['symbol']);
            $portfolioBeta += ($holding['weight_percentage'] / 100) * $assetBeta;
        }
        
        // Calculate value at risk (VaR)
        $var95 = $this->calculateVaR($holdings, 0.95);
        $var99 = $this->calculateVaR($holdings, 0.99);
        
        return [
            'concentration_risk' => $concentrationRisk,
            'portfolio_beta' => $portfolioBeta,
            'var_95' => $var95,
            'var_99' => $var99,
            'risk_level' => $this->assessRiskLevel($concentrationRisk, $portfolioBeta),
            'stress_test_results' => $this->performStressTest($holdings)
        ];
    }
    
    /**
     * Analyze portfolio allocation
     */
    private function analyzeAllocation($holdings) {
        // Group by asset categories
        $categories = [
            'large_cap' => ['BTC', 'ETH', 'BNB'],
            'mid_cap' => ['ADA', 'DOT', 'SOL', 'MATIC'],
            'small_cap' => ['AVAX', 'LINK'],
            'stablecoin' => ['USDT', 'USDC', 'DAI']
        ];
        
        $allocationByCategory = [];
        $totalValue = array_sum(array_column($holdings, 'current_value'));
        
        foreach ($categories as $category => $symbols) {
            $categoryValue = 0;
            foreach ($holdings as $holding) {
                if (in_array($holding['symbol'], $symbols)) {
                    $categoryValue += $holding['current_value'];
                }
            }
            $allocationByCategory[$category] = [
                'value' => $categoryValue,
                'percentage' => $totalValue > 0 ? ($categoryValue / $totalValue) * 100 : 0
            ];
        }
        
        return [
            'by_category' => $allocationByCategory,
            'by_asset' => array_column($holdings, 'current_value', 'symbol'),
            'diversification_score' => $this->calculateDiversificationScore($holdings),
            'allocation_efficiency' => $this->calculateAllocationEfficiency($holdings)
        ];
    }
    
    /**
     * Generate investment recommendations
     */
    private function generateRecommendations($holdings) {
        $recommendations = [];
        
        // Check for overconcentration
        $maxWeight = max(array_column($holdings, 'weight_percentage'));
        if ($maxWeight > 50) {
            $recommendations[] = 'Consider reducing position in largest holding to reduce concentration risk';
        }
        
        // Check for underperformance
        $underperforming = array_filter($holdings, fn($h) => $h['unrealized_pnl_percentage'] < -15);
        if (count($underperforming) > 2) {
            $recommendations[] = 'Review underperforming assets and consider rebalancing';
        }
        
        // Check for missing diversification
        if (count($holdings) < 5) {
            $recommendations[] = 'Consider adding more assets to improve diversification';
        }
        
        return $recommendations;
    }
    
    /**
     * Calculate volatility
     */
    private function calculateVolatility($returns) {
        if (empty($returns)) return 0;
        
        $mean = array_sum($returns) / count($returns);
        $squaredDiffs = array_map(function($return) use ($mean) {
            return pow($return - $mean, 2);
        }, $returns);
        
        $variance = array_sum($squaredDiffs) / count($returns);
        return sqrt($variance);
    }
    
    /**
     * Calculate Sharpe ratio
     */
    private function calculateSharpeRatio($return, $volatility, $riskFreeRate = 0.02) {
        if ($volatility == 0) return 0;
        return ($return - $riskFreeRate) / $volatility;
    }
    
    /**
     * Calculate maximum drawdown
     */
    private function calculateMaxDrawdown($data) {
        if (empty($data)) return 0;
        
        $peak = $data[0]['value'];
        $maxDrawdown = 0;
        
        foreach ($data as $point) {
            if ($point['value'] > $peak) {
                $peak = $point['value'];
            }
            
            $drawdown = ($peak - $point['value']) / $peak;
            if ($drawdown > $maxDrawdown) {
                $maxDrawdown = $drawdown;
            }
        }
        
        return $maxDrawdown * 100;
    }
    
    /**
     * Get current price for cryptocurrency
     */
    private function getCurrentPrice($symbol) {
        // Mock implementation - in production, fetch from API
        $prices = [
            'BTC' => 45000,
            'ETH' => 3000,
            'USDT' => 1,
            'BNB' => 400,
            'ADA' => 1.2,
            'DOT' => 25,
            'SOL' => 100,
            'MATIC' => 1.5,
            'AVAX' => 35,
            'LINK' => 15
        ];
        
        return $prices[$symbol] ?? 0;
    }
    
    /**
     * Get asset beta
     */
    private function getAssetBeta($symbol) {
        // Mock implementation - in production, calculate from historical data
        $betas = [
            'BTC' => 1.0,
            'ETH' => 1.2,
            'USDT' => 0.1,
            'BNB' => 1.1,
            'ADA' => 1.3,
            'DOT' => 1.4,
            'SOL' => 1.5,
            'MATIC' => 1.2,
            'AVAX' => 1.3,
            'LINK' => 1.1
        ];
        
        return $betas[$symbol] ?? 1.0;
    }
    
    /**
     * Convert timeframe to days
     */
    private function convertTimeframeToDays($timeframe) {
        $timeframes = [
            '1d' => 1,
            '7d' => 7,
            '30d' => 30,
            '90d' => 90,
            '1y' => 365
        ];
        
        return $timeframes[$timeframe] ?? 30;
    }
    
    /**
     * Store rebalancing plan
     */
    private function storeRebalancingPlan($portfolioId, $actions) {
        $sql = "INSERT INTO portfolio_rebalancing_plans 
                (portfolio_id, actions, created_at) 
                VALUES (:portfolio_id, :actions, NOW())";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':portfolio_id', $portfolioId);
        $stmt->bindParam(':actions', json_encode($actions));
        
        $stmt->execute();
    }
    
    /**
     * Estimate rebalancing cost
     */
    private function estimateRebalancingCost($actions) {
        $totalCost = 0;
        $feeRate = 0.001; // 0.1% trading fee
        
        foreach ($actions as $action) {
            $totalCost += $action['amount'] * $feeRate;
        }
        
        return $totalCost;
    }
    
    // Additional helper methods
    private function calculateBeta($portfolioId) {
        // Calculate portfolio beta vs market
        return 1.1; // Mock value
    }
    
    private function calculateAlpha($portfolioId) {
        // Calculate portfolio alpha
        return 0.05; // Mock value
    }
    
    private function calculateVaR($holdings, $confidence) {
        // Calculate Value at Risk
        $totalValue = array_sum(array_column($holdings, 'current_value'));
        return $totalValue * 0.05; // Mock 5% VaR
    }
    
    private function assessRiskLevel($concentration, $beta) {
        if ($concentration > 50 || $beta > 1.5) return 'high';
        if ($concentration > 30 || $beta > 1.2) return 'medium';
        return 'low';
    }
    
    private function performStressTest($holdings) {
        // Perform stress testing scenarios
        return [
            'market_crash' => -0.30, // -30% in market crash
            'crypto_winter' => -0.60, // -60% in crypto winter
            'regulatory_crackdown' => -0.40 // -40% in regulatory crackdown
        ];
    }
    
    private function calculateDiversificationScore($holdings) {
        // Calculate diversification score (0-100)
        $count = count($holdings);
        $weights = array_column($holdings, 'weight_percentage');
        $maxWeight = max($weights);
        
        $score = 0;
        if ($count >= 5) $score += 30;
        if ($count >= 10) $score += 20;
        if ($maxWeight < 40) $score += 25;
        if ($maxWeight < 25) $score += 25;
        
        return $score;
    }
    
    private function calculateAllocationEfficiency($holdings) {
        // Calculate allocation efficiency
        return 85; // Mock efficiency score
    }
}
?>

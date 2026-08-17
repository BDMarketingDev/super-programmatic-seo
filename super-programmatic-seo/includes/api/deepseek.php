<?php
/**
 * Google Gemini API Integration for Super Programmatic SEO
 * * @package Super_Programmatic_SEO
 * * @author  Defin Azul Dev Team
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Google Gemini API Class
 */
class PSEO_Google_Gemini_API {

    const BASE_URL = 'https://generativelanguage.googleapis.com/v1';
    
    /**
     * Handle Gemini-specific errors
     */
    public static function handle_gemini_error($response_code, $response_body) {
        $error_details = json_decode($response_body, true);
        
        if ($response_code === 404) {
            return '🔴 Error de Conexión Gemini: El proyecto de Google Cloud requiere que se habilite una cuenta de facturación, incluso para el nivel de uso gratuito. Por favor, asegúrese de que el proyecto de su API Key esté vinculado a una cuenta de facturación activa en: https://console.cloud.google.com/billing';
        }
        
        if ($response_code === 403) {
            return 'Gemini API Error 403: Permission denied. Check if your API key is valid and has proper permissions.';
        }
        
        return 'Gemini HTTP Error: ' . $response_code . ' - ' . ($error_details['error']['message'] ?? 'Unknown error');
    }
    
    /**
     * Test API connection
     */
    public static function test_connection($api_key) {
        // Test with a simple content generation request - URL CORREGIDA
        $api_url = 'https://generativelanguage.googleapis.com/v1/models/gemini-1.5-flash:generateContent?key=' . $api_key;
        
        $data = [
            'contents' => [
                [
                    'parts' => [
                        [
                            'text' => 'Hello, this is a test connection.'
                        ]
                    ]
                ]
            ],
            'generationConfig' => [
                'maxOutputTokens' => 10
            ]
        ];

        $response = wp_remote_post($api_url, [
            'headers' => [
                'Content-Type' => 'application/json',
            ],
            'body' => json_encode($data),
            'timeout' => 15
        ]);

        if (is_wp_error($response)) {
            return array(
                'success' => false,
                'message' => 'Connection failed: ' . $response->get_error_message()
            );
        }

        $http_code = wp_remote_retrieve_response_code($response);
        if ($http_code !== 200) {
            $response_body = wp_remote_retrieve_body($response);
            $error_message = self::handle_gemini_error($http_code, $response_body);
            return array(
                'success' => false,
                'message' => $error_message
            );
        }

        $body = json_decode(wp_remote_retrieve_body($response), true);

        if (isset($body['error'])) {
            return array(
                'success' => false,
                'message' => 'API Error: ' . $body['error']['message']
            );
        }

        return array(
            'success' => true,
            'message' => '✓ Connection successful!',
            'models'  => ['gemini-pro']
        );
    }

    /**
     * Generate content using Google Gemini
     */
    public static function generate_content($api_key, $prompt, $options = array()) {
        // Google Gemini API configuration - URL CORREGIDA
        $api_url = 'https://generativelanguage.googleapis.com/v1/models/gemini-1.5-flash:generateContent?key=' . $api_key;
        
        $data = [
            'contents' => [
                [
                    'parts' => [
                        [
                            'text' => $prompt
                        ]
                    ]
                ]
            ],
            'generationConfig' => [
                'temperature' => 0.7,
                'maxOutputTokens' => 4000,
                'topP' => 0.8,
                'topK' => 40
            ]
        ];

        // DEBUG: Log API request details
        error_log('Gemini API URL: ' . $api_url);
        error_log('Gemini Request: ' . json_encode($data));

        $response = wp_remote_post($api_url, [
            'headers' => [
                'Content-Type' => 'application/json',
            ],
            'body' => json_encode($data),
            'timeout' => 60
        ]);

        // DEBUG: Log response details
        error_log('Gemini Response Code: ' . wp_remote_retrieve_response_code($response));
        error_log('Gemini Response Body: ' . wp_remote_retrieve_body($response));

        if (is_wp_error($response)) {
            error_log('Google Gemini API Error: ' . $response->get_error_message());
            return new WP_Error('api_error', 'Google Gemini API error: ' . $response->get_error_message());
        }

        $http_code = wp_remote_retrieve_response_code($response);
        if ($http_code !== 200) {
            $response_body = wp_remote_retrieve_body($response);
            $error_message = self::handle_gemini_error($http_code, $response_body);
            error_log('Google Gemini HTTP Error: ' . $error_message);
            return new WP_Error('api_error', $error_message);
        }

        // Procesamiento de respuesta CORREGIDO
        if (!is_wp_error($response)) {
            $body = json_decode(wp_remote_retrieve_body($response), true);
            
            // Verificar si hay error en la respuesta
            if (isset($body['error'])) {
                error_log('Gemini API Error: ' . print_r($body['error'], true));
                $error_message = 'Google Gemini Error: ' . $body['error']['message'];
                error_log($error_message);
                return new WP_Error('api_error', $error_message);
            }
            
            // Extraer contenido correctamente
            $generated_content = $body['candidates'][0]['content']['parts'][0]['text'] ?? '';
            
            if (empty($generated_content)) {
                error_log('Google Gemini Empty Response: ' . print_r($body, true));
                return new WP_Error('api_error', 'Google Gemini error: Empty response from API.');
            }
            
            return $generated_content;
        }

        return new WP_Error('api_error', 'Google Gemini error: Unknown error occurred.');
    }
    
    /**
     * Generate article with selected AI service
     * For FREE version, always use Groq
     */
    public static function generate_article_with_ai($prompt) {
        // FREE version always uses Groq
        if (defined('SUPER_PROGRAMMATIC_SEO_IS_PRO') && !SUPER_PROGRAMMATIC_SEO_IS_PRO) {
            return self::generate_with_groq($prompt);
        }
        
        // PRO version can select AI service
        $ai_service = get_option('ai_service', 'groq');
        
        switch($ai_service) {
            case 'groq':
                return self::generate_with_groq($prompt);
            case 'gemini':
                return self::generate_with_gemini($prompt);
            case 'huggingface':
                return self::generate_with_huggingface($prompt);
            default:
                return self::generate_with_groq($prompt);
        }
    }
    
    /**
     * Generate with Groq (FREE version default)
     */
    public static function generate_with_groq($prompt) {
        $api_key = get_option('groq_api_key');
        if (empty($api_key)) {
            return new WP_Error('api_error', 'Groq API key is not configured. Please configure it in API Settings.');
        }
        
        return self::generate_with_groq_api($api_key, $prompt);
    }
    
    /**
     * Test Groq API connection
     */
    public static function test_groq_connection($api_key) {
        // Test with a simple content generation request
        $api_url = 'https://api.groq.com/openai/v1/chat/completions';
        
        $data = [
            'model' => 'llama-3.3-70b-versatile',
            'messages' => [
                [
                    'role' => 'user',
                    'content' => 'Hello, this is a test connection. Please respond with "Connection successful".'
                ]
            ],
            'max_tokens' => 20,
            'temperature' => 0.5
        ];

        $response = wp_remote_post($api_url, [
            'headers' => [
                'Authorization' => 'Bearer ' . $api_key,
                'Content-Type' => 'application/json',
            ],
            'body' => json_encode($data),
            'timeout' => 15
        ]);

        if (is_wp_error($response)) {
            return array(
                'success' => false,
                'message' => 'Connection failed: ' . $response->get_error_message()
            );
        }

        $http_code = wp_remote_retrieve_response_code($response);
        if ($http_code !== 200) {
            $response_body = wp_remote_retrieve_body($response);
            $error_data = json_decode($response_body, true);
            $error_message = isset($error_data['error']['message']) ? $error_data['error']['message'] : 'Unknown error';
            
            if ($http_code === 401) {
                $error_message = 'Authentication failed. Please check your Groq API key.';
            } elseif ($http_code === 429) {
                $error_message = 'Rate limit exceeded. Please try again later.';
            }
            
            return array(
                'success' => false,
                'message' => 'HTTP Error ' . $http_code . ': ' . $error_message
            );
        }

        $body = json_decode(wp_remote_retrieve_body($response), true);

        if (isset($body['error'])) {
            return array(
                'success' => false,
                'message' => 'API Error: ' . ($body['error']['message'] ?? 'Unknown error')
            );
        }

        if (isset($body['choices'][0]['message']['content'])) {
            return array(
                'success' => true,
                'message' => '✓ Connection successful! Groq API is working correctly.',
                'models'  => ['llama-3.3-70b-versatile', 'llama-3.1-70b-versatile', 'mixtral-8x7b-32768']
            );
        }

        return array(
            'success' => false,
            'message' => 'Invalid response format from Groq API'
        );
    }
    
    /**
     * Generate content using Groq API
     */
    public static function generate_with_groq_api($api_key, $prompt, $options = array()) {
        // Groq API endpoint
        $api_url = 'https://api.groq.com/openai/v1/chat/completions';
        
        $data = [
            'model' => $options['model'] ?? 'llama-3.3-70b-versatile', // Default Groq model
            'messages' => [
                [
                    'role' => 'user',
                    'content' => $prompt
                ]
            ],
            'temperature' => $options['temperature'] ?? 0.7,
            'max_tokens' => $options['max_tokens'] ?? 4000,
            'top_p' => $options['top_p'] ?? 1,
            'stream' => false
        ];

        // Log API request for debugging
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log('Groq API Request: ' . json_encode($data));
        }

        $response = wp_remote_post($api_url, [
            'headers' => [
                'Authorization' => 'Bearer ' . $api_key,
                'Content-Type' => 'application/json',
            ],
            'body' => json_encode($data),
            'timeout' => 60
        ]);

        // Log response for debugging
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log('Groq API Response Code: ' . wp_remote_retrieve_response_code($response));
            error_log('Groq API Response Body: ' . wp_remote_retrieve_body($response));
        }

        if (is_wp_error($response)) {
            error_log('Groq API Error: ' . $response->get_error_message());
            return new WP_Error('api_error', 'Groq API error: ' . $response->get_error_message());
        }

        $http_code = wp_remote_retrieve_response_code($response);
        if ($http_code !== 200) {
            $response_body = wp_remote_retrieve_body($response);
            error_log('Groq HTTP Error: ' . $http_code . ' - ' . $response_body);
            
            $error_data = json_decode($response_body, true);
            $error_message = isset($error_data['error']['message']) ? $error_data['error']['message'] : 'Unknown error';
            
            if ($http_code === 401) {
                return new WP_Error('api_error', 'Groq API Authentication Error: Invalid API key. Please check your API key in settings.');
            } elseif ($http_code === 429) {
                return new WP_Error('api_error', 'Groq API Rate Limit: You have exceeded your rate limit. Please try again later.');
            } elseif ($http_code === 400) {
                return new WP_Error('api_error', 'Groq API Bad Request: ' . $error_message);
            }
            
            return new WP_Error('api_error', 'Groq HTTP Error: ' . $http_code . ' - ' . $error_message);
        }

        $body = json_decode(wp_remote_retrieve_body($response), true);

        if (isset($body['error'])) {
            error_log('Groq Error Response: ' . print_r($body['error'], true));
            $error_message = isset($body['error']['message']) ? $body['error']['message'] : 'Unknown error';
            return new WP_Error('api_error', 'Groq API error: ' . $error_message);
        }

        // Extract generated content from Groq response
        if (!isset($body['choices'][0]['message']['content'])) {
            error_log('Groq Invalid Response Format: ' . print_r($body, true));
            return new WP_Error('api_error', 'Groq API error: Invalid response format');
        }

        $generated_content = $body['choices'][0]['message']['content'];
        
        if (empty($generated_content)) {
            error_log('Groq Empty Response: ' . print_r($body, true));
            return new WP_Error('api_error', 'Groq API error: Empty response from API');
        }
        
        return $generated_content;
    }
    
    /**
     * Generate with Google Gemini
     */
    public static function generate_with_gemini($prompt) {
        $api_key = get_option('gemini_api_key');
        if (empty($api_key)) {
            return new WP_Error('api_error', 'Google Gemini API key is not configured.');
        }
        
        // Use the existing Gemini implementation
        return self::generate_content($api_key, $prompt);
    }
    
    /**
     * Generate with Hugging Face
     */
    public static function generate_with_huggingface($prompt) {
        $api_key = get_option('hf_api_key');
        if (empty($api_key)) {
            return new WP_Error('api_error', 'Hugging Face API key is not configured.');
        }
        
        $api_url = 'https://api-inference.huggingface.co/models/mistralai/Mistral-7B-Instruct-v0.2';
        
        $data = [
            'inputs' => $prompt,
            'parameters' => [
                'max_new_tokens' => 2000,
                'temperature' => 0.7,
                'return_full_text' => false
            ]
        ];

        $response = wp_remote_post($api_url, [
            'headers' => [
                'Authorization' => 'Bearer ' . $api_key,
                'Content-Type' => 'application/json',
            ],
            'body' => json_encode($data),
            'timeout' => 60
        ]);

        if (is_wp_error($response)) {
            error_log('Hugging Face API Error: ' . $response->get_error_message());
            return new WP_Error('api_error', 'Hugging Face API error: ' . $response->get_error_message());
        }

        $http_code = wp_remote_retrieve_response_code($response);
        if ($http_code !== 200) {
            $response_body = wp_remote_retrieve_body($response);
            error_log('Hugging Face HTTP Error: ' . $http_code . ' - ' . $response_body);
            
            if ($http_code === 404) {
                return new WP_Error('api_error', '🔴 Error de Modelo Hugging Face: El modelo especificado no fue encontrado. Esto puede deberse a que el modelo no está disponible o la URL del endpoint es incorrecta. Por favor, verifique la configuración del modelo.');
            }
            
            return new WP_Error('api_error', 'Hugging Face HTTP Error: ' . $http_code);
        }

        $body = json_decode(wp_remote_retrieve_body($response), true);

        if (isset($body['error'])) {
            error_log('Hugging Face Error: ' . $body['error']);
            return new WP_Error('api_error', 'Hugging Face error: ' . $body['error']);
        }

        if (!isset($body[0]['generated_text'])) {
            error_log('Hugging Face Error: Invalid response format.');
            return new WP_Error('api_error', 'Hugging Face error: Invalid response format.');
        }

        return $body[0]['generated_text'];
    }

    /**
     * Get available models
     */
    public static function get_models($api_key) {
        $response = wp_remote_get(self::BASE_URL . '/models', array(
            'headers' => array(
                'Authorization' => 'Bearer ' . $api_key,
                'Content-Type'  => 'application/json'
            ),
            'timeout' => 15
        ));

        if (!is_wp_error($response)) {
            $body = json_decode(wp_remote_retrieve_body($response), true);
            return $body['data'] ?? [];
        }

        return [];
    }
}
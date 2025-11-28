<?php
/**
 * Forms REST API Controller
 *
 * Handles CRUD operations for forms via REST API
 * Following MVC pattern and Single Responsibility Principle
 *
 * @package FormaX\Controllers
 */

namespace FormaX\Controllers;

use FormaX\Abstracts\AbstractController;
use FormaX\Repositories\FormRepository;
use FormaX\Models\Form;

/**
 * FormsController Class
 */
class FormsController extends AbstractController {
    
    /**
     * Base route
     *
     * @var string
     */
    protected string $route = '/forms';
    
    /**
     * Form repository
     *
     * @var FormRepository
     */
    private FormRepository $formRepository;
    
    /**
     * Constructor
     *
     * @param FormRepository $formRepository
     */
    public function __construct(FormRepository $formRepository) {
        $this->formRepository = $formRepository;
    }
    
    /**
     * Register REST API routes
     *
     * @return void
     */
    public function registerRoutes(): void {
        // GET /forms - List all forms
        $this->registerRoute('', [
            'methods' => 'GET',
            'callback' => [$this, 'getForms'],
            'permission_callback' => [$this, 'checkPermissions'],
            'args' => [
                'page' => [
                    'default' => 1,
                    'sanitize_callback' => 'absint',
                ],
                'per_page' => [
                    'default' => 20,
                    'sanitize_callback' => 'absint',
                ],
                'status' => [
                    'default' => '',
                    'sanitize_callback' => 'sanitize_text_field',
                ],
                'search' => [
                    'default' => '',
                    'sanitize_callback' => 'sanitize_text_field',
                ]
            ]
        ]);
        
        // POST /forms - Create new form
        $this->registerRoute('', [
            'methods' => 'POST',
            'callback' => [$this, 'createForm'],
            'permission_callback' => [$this, 'checkPermissions'],
            'args' => [
                'title' => [
                    'required' => true,
                    'sanitize_callback' => 'sanitize_text_field',
                    'validate_callback' => function($value) {
                        return !empty($value) && strlen($value) <= 255;
                    }
                ],
                'description' => [
                    'sanitize_callback' => 'sanitize_textarea_field',
                ],
                'fields' => [
                    'default' => [],
                    'validate_callback' => function($value) {
                        return is_array($value);
                    }
                ],
                'settings' => [
                    'default' => [],
                    'validate_callback' => function($value) {
                        return is_array($value);
                    }
                ],
                'status' => [
                    'default' => 'draft',
                    'sanitize_callback' => 'sanitize_text_field',
                    'validate_callback' => function($value) {
                        return in_array($value, ['active', 'inactive', 'draft'], true);
                    }
                ]
            ]
        ]);
        
        // GET /forms/{id} - Get single form
        $this->registerRoute('/(?P<id>\d+)', [
            'methods' => 'GET',
            'callback' => [$this, 'getForm'],
            'permission_callback' => [$this, 'checkPermissions'],
            'args' => [
                'id' => [
                    'required' => true,
                    'sanitize_callback' => 'absint',
                ]
            ]
        ]);
        
        // PUT /forms/{id} - Update form
        $this->registerRoute('/(?P<id>\d+)', [
            'methods' => 'PUT',
            'callback' => [$this, 'updateForm'],
            'permission_callback' => [$this, 'checkPermissions'],
            'args' => [
                'id' => [
                    'required' => true,
                    'sanitize_callback' => 'absint',
                ],
                'title' => [
                    'sanitize_callback' => 'sanitize_text_field',
                ],
                'description' => [
                    'sanitize_callback' => 'sanitize_textarea_field',
                ],
                'fields' => [
                    'validate_callback' => function($value) {
                        return is_array($value);
                    }
                ],
                'settings' => [
                    'validate_callback' => function($value) {
                        return is_array($value);
                    }
                ],
                'status' => [
                    'sanitize_callback' => 'sanitize_text_field',
                    'validate_callback' => function($value) {
                        return in_array($value, ['active', 'inactive', 'draft'], true);
                    }
                ]
            ]
        ]);
        
        // DELETE /forms/{id} - Delete form
        $this->registerRoute('/(?P<id>\d+)', [
            'methods' => 'DELETE',
            'callback' => [$this, 'deleteForm'],
            'permission_callback' => [$this, 'checkPermissions'],
            'args' => [
                'id' => [
                    'required' => true,
                    'sanitize_callback' => 'absint',
                ]
            ]
        ]);
        
        // POST /forms/{id}/duplicate - Duplicate form
        $this->registerRoute('/(?P<id>\d+)/duplicate', [
            'methods' => 'POST',
            'callback' => [$this, 'duplicateForm'],
            'permission_callback' => [$this, 'checkPermissions'],
            'args' => [
                'id' => [
                    'required' => true,
                    'sanitize_callback' => 'absint',
                ],
                'title' => [
                    'sanitize_callback' => 'sanitize_text_field',
                ]
            ]
        ]);
        
        // GET /forms/statistics - Get forms statistics
        $this->registerRoute('/statistics', [
            'methods' => 'GET',
            'callback' => [$this, 'getStatistics'],
            'permission_callback' => [$this, 'checkPermissions']
        ]);
    }
    
    /**
     * Get forms list
     *
     * @param \WP_REST_Request $request
     * @return \WP_REST_Response
     */
    public function getForms($request) {
        try {
            $params = $this->getPaginationParams($request);
            $status = $request->get_param('status');
            $search = $request->get_param('search');
            
            $conditions = [];
            if (!empty($status)) {
                $conditions['status'] = $status;
            }
            
            if (!empty($search)) {
                $forms = $this->formRepository->searchByTitle($search, ['created_at' => 'DESC'], $params['per_page'], $params['offset']);
                $total = $this->formRepository->count(['title' => $search]); // Simplified count for search
            } else {
                $forms = $this->formRepository->findAll($conditions, ['created_at' => 'DESC'], $params['per_page'], $params['offset']);
                $total = $this->formRepository->count($conditions);
            }
            
            // Convert forms to API array format
            $data = array_map(function($form) {
                if ($form instanceof Form) {
                    return $form->toApiArray();
                }
                return [];
            }, $forms);

            $responseData = [
                'forms' => $data,
                'total' => $total,
                'total_pages' => ceil($total / $params['per_page']),
                'current_page' => $params['page'],
                'per_page' => $params['per_page']
            ];

            $response = $this->successResponse($responseData);
            return $this->addPaginationHeaders($response, $params, $total);        } catch (\Exception $e) {
            return $this->errorResponse('Failed to retrieve forms: ' . $e->getMessage(), 500);
        }
    }
    
    /**
     * Get single form
     *
     * @param \WP_REST_Request $request
     * @return \WP_REST_Response
     */
    public function getForm($request) {
        try {
            $id = $request->get_param('id');
            $form = $this->formRepository->find($id);
            
            if (!$form) {
                return $this->errorResponse('Form not found', 404);
            }
            
            if ($form instanceof Form) {
                return $this->successResponse($form->toApiArray());
            }
            
            return $this->errorResponse('Invalid form data', 500);
            
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to retrieve form: ' . $e->getMessage(), 500);
        }
    }
    
    /**
     * Create new form
     *
     * @param \WP_REST_Request $request
     * @return \WP_REST_Response
     */
    public function createForm($request) {
        try {
            $data = [
                'title' => $request->get_param('title'),
                'description' => $request->get_param('description'),
                'fields' => $request->get_param('fields') ?: [],
                'settings' => $request->get_param('settings') ?: [],
                'status' => $request->get_param('status') ?: 'active',
                'created_by' => get_current_user_id()
            ];
            
            // Check if title already exists
            if ($this->formRepository->titleExists($data['title'])) {
                return $this->errorResponse('A form with this title already exists', 409);
            }
            
            $form = new Form($data);
            
            if (!$form->isValid()) {
                return $this->errorResponse('Validation failed', 422, $form->getErrors());
            }
            
            if ($this->formRepository->save($form)) {
                return $this->successResponse($form->toApiArray(), 'Form created successfully', 201);
            }
            
            return $this->errorResponse('Failed to create form', 500);
            
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to create form: ' . $e->getMessage(), 500);
        }
    }
    
    /**
     * Update form
     *
     * @param \WP_REST_Request $request
     * @return \WP_REST_Response
     */
    public function updateForm($request) {
        try {
            $id = $request->get_param('id');
            $form = $this->formRepository->find($id);
            
            if (!$form || !($form instanceof Form)) {
                return $this->errorResponse('Form not found', 404);
            }
            
            // Update only provided fields
            $params = $request->get_params();
            
            unset($params['id']); // Remove ID from update data
            unset($params['created_at']); // Don't update created_at
            unset($params['created_by']); // Don't update created_by
            
            foreach ($params as $key => $value) {
                $setter = 'set' . ucfirst($this->snakeToCamel($key));
                if (method_exists($form, $setter)) {
                    $form->$setter($value);
                }
            }
            
            // Check title uniqueness if title is being updated
            if (isset($params['title']) && $this->formRepository->titleExists($params['title'], $id)) {
                return $this->errorResponse('A form with this title already exists', 409);
            }
            
            if (!$form->isValid()) {
                return $this->errorResponse('Validation failed', 422, $form->getErrors());
            }
            
            if ($this->formRepository->save($form)) {
                return $this->successResponse($form->toApiArray(), 'Form updated successfully');
            }
            
            return $this->errorResponse('Failed to update form', 500);
            
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to update form: ' . $e->getMessage(), 500);
        }
    }
    
    /**
     * Delete form
     *
     * @param \WP_REST_Request $request
     * @return \WP_REST_Response
     */
    public function deleteForm($request) {
        try {
            $id = $request->get_param('id');
            $form = $this->formRepository->find($id);
            
            if (!$form) {
                return $this->errorResponse('Form not found', 404);
            }
            
            if ($this->formRepository->delete($form)) {
                return $this->successResponse(null, 'Form deleted successfully');
            }
            
            return $this->errorResponse('Failed to delete form', 500);
            
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to delete form: ' . $e->getMessage(), 500);
        }
    }
    
    /**
     * Duplicate form
     *
     * @param \WP_REST_Request $request
     * @return \WP_REST_Response
     */
    public function duplicateForm($request) {
        try {
            $id = $request->get_param('id');
            $newTitle = $request->get_param('title');
            
            $duplicatedForm = $this->formRepository->duplicate($id, $newTitle);
            
            if ($duplicatedForm) {
                return $this->successResponse($duplicatedForm->toApiArray(), 'Form duplicated successfully', 201);
            }
            
            return $this->errorResponse('Failed to duplicate form', 500);
            
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to duplicate form: ' . $e->getMessage(), 500);
        }
    }
    
    /**
     * Get forms statistics
     *
     * @param \WP_REST_Request $request
     * @return \WP_REST_Response
     */
    public function getStatistics($request) {
        try {
            $stats = $this->formRepository->getStatistics();
            return $this->successResponse($stats);
            
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to retrieve statistics: ' . $e->getMessage(), 500);
        }
    }
    
    /**
     * Convert snake_case to camelCase
     *
     * @param string $input
     * @return string
     */
    private function snakeToCamel(string $input): string {
        return lcfirst(str_replace('_', '', ucwords($input, '_')));
    }
}

<?php
/**
 * Dependency Injection Container
 *
 * Simple IoC container for managing dependencies
 * Following Dependency Inversion Principle
 *
 * @package FormaX\Core
 */

namespace FormaX\Core;

/**
 * Container Class
 */
class Container {
    
    /**
     * Registered bindings
     *
     * @var array
     */
    private array $bindings = [];
    
    /**
     * Singleton instances
     *
     * @var array
     */
    private array $instances = [];
    
    /**
     * Register a binding
     *
     * @param string $abstract
     * @param callable|string $concrete
     * @param bool $singleton
     * @return void
     */
    public function bind(string $abstract, $concrete = null, bool $singleton = false): void {
        if ($concrete === null) {
            $concrete = $abstract;
        }
        
        $this->bindings[$abstract] = [
            'concrete' => $concrete,
            'singleton' => $singleton
        ];
    }
    
    /**
     * Register a singleton binding
     *
     * @param string $abstract
     * @param callable|string $concrete
     * @return void
     */
    public function singleton(string $abstract, $concrete = null): void {
        $this->bind($abstract, $concrete, true);
    }
    
    /**
     * Register an existing instance as singleton
     *
     * @param string $abstract
     * @param object $instance
     * @return void
     */
    public function instance(string $abstract, object $instance): void {
        $this->instances[$abstract] = $instance;
    }
    
    /**
     * Resolve a binding from the container
     *
     * @param string $abstract
     * @param array $parameters
     * @return mixed
     */
    public function make(string $abstract, array $parameters = []) {
        // Check if we have a singleton instance
        if (isset($this->instances[$abstract])) {
            return $this->instances[$abstract];
        }
        
        // Check if we have a binding
        if (!isset($this->bindings[$abstract])) {
            // Try to auto-resolve if it's a class
            if (class_exists($abstract)) {
                return $this->resolve($abstract, $parameters);
            }
            
            // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Exception message with dynamic class name
            throw new \Exception("No binding found for {$abstract}");
        }
        
        $binding = $this->bindings[$abstract];
        $concrete = $binding['concrete'];
        
        // Resolve the concrete implementation
        if (is_callable($concrete)) {
            $instance = $concrete($this, $parameters);
        } else {
            $instance = $this->resolve($concrete, $parameters);
        }
        
        // Store as singleton if required
        if ($binding['singleton']) {
            $this->instances[$abstract] = $instance;
        }
        
        return $instance;
    }
    
    /**
     * Resolve a class using reflection
     *
     * @param string $className
     * @param array $parameters
     * @return object
     */
    private function resolve(string $className, array $parameters = []): object {
        $reflection = new \ReflectionClass($className);
        
        if (!$reflection->isInstantiable()) {
            // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Exception message with dynamic class name
            throw new \Exception("Class {$className} is not instantiable");
        }
        
        $constructor = $reflection->getConstructor();
        
        if ($constructor === null) {
            return new $className();
        }
        
        $dependencies = $this->resolveDependencies($constructor, $parameters);
        
        return $reflection->newInstanceArgs($dependencies);
    }
    
    /**
     * Resolve constructor dependencies
     *
     * @param \ReflectionMethod $constructor
     * @param array $parameters
     * @return array
     */
    private function resolveDependencies(\ReflectionMethod $constructor, array $parameters = []): array {
        $dependencies = [];
        
        foreach ($constructor->getParameters() as $parameter) {
            $name = $parameter->getName();
            
            // Check if parameter was provided
            if (isset($parameters[$name])) {
                $dependencies[] = $parameters[$name];
                continue;
            }
            
            // Try to resolve by type hint
            $type = $parameter->getType();
            
            if ($type && $type instanceof \ReflectionNamedType && !$type->isBuiltin()) {
                $typeName = $type->getName();
                
                try {
                    $dependencies[] = $this->make($typeName);
                    continue;
                } catch (\Exception $e) {
                    // Fall through to default value check
                }
            }
            
            // Check for default value
            if ($parameter->isDefaultValueAvailable()) {
                $dependencies[] = $parameter->getDefaultValue();
                continue;
            }
            
            // Check if parameter is nullable
            if ($type && $type->allowsNull()) {
                $dependencies[] = null;
                continue;
            }
            
            // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Exception message with dynamic parameter info
            throw new \Exception("Cannot resolve parameter {$name} for constructor of {$constructor->getDeclaringClass()->getName()}");
        }
        
        return $dependencies;
    }
    
    /**
     * Check if an abstract is bound
     *
     * @param string $abstract
     * @return bool
     */
    public function bound(string $abstract): bool {
        return isset($this->bindings[$abstract]) || isset($this->instances[$abstract]);
    }
    
    /**
     * Remove a binding
     *
     * @param string $abstract
     * @return void
     */
    public function forget(string $abstract): void {
        unset($this->bindings[$abstract], $this->instances[$abstract]);
    }
    
    /**
     * Get all bindings
     *
     * @return array
     */
    public function getBindings(): array {
        return $this->bindings;
    }
    
    /**
     * Get all instances
     *
     * @return array
     */
    public function getInstances(): array {
        return $this->instances;
    }
    
    /**
     * Clear all bindings and instances
     *
     * @return void
     */
    public function flush(): void {
        $this->bindings = [];
        $this->instances = [];
    }
    
    /**
     * Call a method with dependency injection
     *
     * @param object|string $class
     * @param string $method
     * @param array $parameters
     * @return mixed
     */
    public function call($class, string $method, array $parameters = []) {
        if (is_string($class)) {
            $class = $this->make($class);
        }
        
        $reflection = new \ReflectionMethod($class, $method);
        $dependencies = $this->resolveDependencies($reflection, $parameters);
        
        return $reflection->invokeArgs($class, $dependencies);
    }
}
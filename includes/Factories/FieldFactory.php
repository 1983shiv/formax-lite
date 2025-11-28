<?php
/**
 * Field Factory
 *
 * Creates field instances using Factory pattern
 *
 * @package FormaX
 */

namespace FormaX\Factories;

use FormaX\Interfaces\FieldInterface;
use FormaX\Fields\TextField;
use FormaX\Fields\EmailField;
use FormaX\Fields\TextareaField;
use FormaX\Fields\SelectField;
use FormaX\Fields\RadioField;
use FormaX\Fields\CheckboxField;
use FormaX\Fields\NumberField;

class FieldFactory {
    /**
     * Registered field types
     *
     * @var array
     */
    private static array $fieldTypes = [
        'text' => TextField::class,
        'email' => EmailField::class,
        'textarea' => TextareaField::class,
        'select' => SelectField::class,
        'radio' => RadioField::class,
        'checkbox' => CheckboxField::class,
        'number' => NumberField::class,
    ];

    /**
     * Create a field instance
     *
     * @param string $type
     * @param array $config
     * @return FieldInterface
     * @throws \InvalidArgumentException
     */
    public static function create(string $type, array $config = []): FieldInterface {
        if (!isset(self::$fieldTypes[$type])) {
            throw new \InvalidArgumentException(
                sprintf(
                    /* translators: %s: field type name */
                    esc_html__('Field type "%s" is not registered', 'formax-lite'),
                    esc_html($type)
                )
            );
        }

        $className = self::$fieldTypes[$type];
        
        if (!class_exists($className)) {
            throw new \InvalidArgumentException(
                sprintf(
                    /* translators: %s: field class name */
                    esc_html__('Field class "%s" does not exist', 'formax-lite'),
                    esc_html($className)
                )
            );
        }

        $field = new $className($config);

        if (!$field instanceof FieldInterface) {
            throw new \InvalidArgumentException(
                sprintf(
                    /* translators: %s: field class name */
                    esc_html__('Field class "%s" must implement FieldInterface', 'formax-lite'),
                    esc_html($className)
                )
            );
        }

        return $field;
    }

    /**
     * Register a new field type
     *
     * @param string $type
     * @param string $className
     * @return void
     */
    public static function register(string $type, string $className): void {
        self::$fieldTypes[$type] = $className;
    }

    /**
     * Unregister a field type
     *
     * @param string $type
     * @return void
     */
    public static function unregister(string $type): void {
        unset(self::$fieldTypes[$type]);
    }

    /**
     * Get all registered field types
     *
     * @return array
     */
    public static function getRegisteredTypes(): array {
        return array_keys(self::$fieldTypes);
    }

    /**
     * Check if a field type is registered
     *
     * @param string $type
     * @return bool
     */
    public static function isRegistered(string $type): bool {
        return isset(self::$fieldTypes[$type]);
    }

    /**
     * Create multiple fields from configuration array
     *
     * @param array $fieldsConfig Array of field configurations
     * @return array
     */
    public static function createMultiple(array $fieldsConfig): array {
        $fields = [];

        foreach ($fieldsConfig as $fieldConfig) {
            if (!isset($fieldConfig['type'])) {
                continue;
            }

            try {
                $fields[] = self::create($fieldConfig['type'], $fieldConfig);
            } catch (\InvalidArgumentException $e) {
                // Skip invalid field
            }
        }

        return $fields;
    }
}

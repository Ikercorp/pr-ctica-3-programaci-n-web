<?php

namespace App\Framework;

use App\Framework\Database;
use PDO;

abstract class Model
{
    protected $table;
    protected $primaryKey = 'id';
    protected $attributes = [];
    protected $fillable = []; // Allow mass assignment

    public function __construct(array $attributes = [])
    {
        $this->fill($attributes);
    }

    public function __get($key)
    {
        return $this->attributes[$key] ?? null;
    }

    public function __set($key, $value)
    {
        $this->attributes[$key] = $value;
    }

    public function fill(array $attributes)
    {
        foreach ($attributes as $key => $value) {
            if (in_array($key, $this->fillable)) {
                $this->attributes[$key] = $value;
            }
        }
        return $this;
    }

    public static function getTableName()
    {
        $instance = new static;
        if ($instance->table) {
            return $instance->table;
        }
        
        // Simple pluralizer: User -> users, Post -> posts
        $className = (new \ReflectionClass($instance))->getShortName();
        return strtolower($className) . 's';
    }

    protected static function getDb()
    {
        return Database::getInstance()->getConnection();
    }

    // --- CRUD Operations ---

    public static function all()
    {
        $table = static::getTableName();
        $stmt = static::getDb()->prepare("SELECT * FROM {$table}");
        $stmt->execute();
        
        // Fetch as instances of the calling class (e.g., User)
        return $stmt->fetchAll(PDO::FETCH_CLASS, static::class);
    }

    public static function find($id)
    {
        $instance = new static;
        $table = $instance->getTableName();
        $pk = $instance->primaryKey;

        $stmt = static::getDb()->prepare("SELECT * FROM {$table} WHERE {$pk} = :id LIMIT 1");
        $stmt->execute(['id' => $id]);
        
        $stmt->setFetchMode(PDO::FETCH_CLASS, static::class);
        return $stmt->fetch();
    }

    public static function create(array $data)
    {
        $instance = new static($data);
        $instance->save();
        return $instance;
    }

    public function save()
    {
        $table = $this->getTableName();
        $attributes = $this->attributes;
        $pk = $this->primaryKey;

        // If primary key exists in attributes and is not null, it's an update
        if (isset($attributes[$pk]) && !empty($attributes[$pk])) {
            // Update
            $id = $attributes[$pk];
            unset($attributes[$pk]); // Don't update ID usually

            $sets = [];
            foreach (array_keys($attributes) as $key) {
                $sets[] = "{$key} = :{$key}";
            }
            $setString = implode(', ', $sets);

            $sql = "UPDATE {$table} SET {$setString} WHERE {$pk} = :primaryKey";
            $stmt = static::getDb()->prepare($sql);
            
            $attributes['primaryKey'] = $id;
            $stmt->execute($attributes);

        } else {
            // Insert
            $columns = implode(', ', array_keys($attributes));
            $placeholders = ':' . implode(', :', array_keys($attributes));

            $sql = "INSERT INTO {$table} ({$columns}) VALUES ({$placeholders})";
            $stmt = static::getDb()->prepare($sql);
            $stmt->execute($attributes);

            // Set the ID on the object
            $this->attributes[$pk] = static::getDb()->lastInsertId();
        }
        
        return $this;
    }

    public function delete()
    {
        $pk = $this->primaryKey;
        if (!isset($this->attributes[$pk])) {
            return false;
        }

        $table = $this->getTableName();
        $sql = "DELETE FROM {$table} WHERE {$pk} = :id";
        $stmt = static::getDb()->prepare($sql);
        return $stmt->execute(['id' => $this->attributes[$pk]]);
    }
    
    public static function where($column, $operator, $value = null)
    {
        if ($value === null) {
            $value = $operator;
            $operator = '=';
        }
        
        $table = static::getTableName();
        $sql = "SELECT * FROM {$table} WHERE {$column} {$operator} :value";
        $stmt = static::getDb()->prepare($sql);
        $stmt->execute(['value' => $value]);
        
        return $stmt->fetchAll(PDO::FETCH_CLASS, static::class);
    }
    
    // --- Relationships ---

    /**
     * Define a one-to-many relationship.
     *
     * @param string $relatedClass Class name of the related model (e.g., Post::class)
     * @param string|null $foreignKey Foreign key on the related model (e.g., 'user_id')
     * @param string|null $localKey Local key on the current model (e.g., 'id')
     * @return array Collection of related models
     */
    public function hasMany($relatedClass, $foreignKey = null, $localKey = null)
    {
        $instance = new $relatedClass;
        // Default FK: If User hasMany Post, FK on posts table is user_id
        $foreignKey = $foreignKey ?: strtolower((new \ReflectionClass($this))->getShortName()) . '_id';
        $localKey = $localKey ?: $this->primaryKey;

        $table = $instance->getTableName();
        
        // Ensure local key value is available
        $localValue = $this->attributes[$localKey] ?? null;
        
        if (!$localValue) {
            return [];
        }

        $stmt = static::getDb()->prepare("SELECT * FROM {$table} WHERE {$foreignKey} = :key");
        $stmt->execute(['key' => $localValue]);
        
        return $stmt->fetchAll(PDO::FETCH_CLASS, $relatedClass);
    }

    /**
     * Define an inverse one-to-one or many-to-one relationship.
     *
     * @param string $relatedClass Class name of the related model (e.g., User::class)
     * @param string|null $foreignKey Foreign key on the current model (e.g., 'user_id')
     * @param string|null $ownerKey Owner key on the related model (e.g., 'id')
     * @return Model|null Related model instance or null
     */
    public function belongsTo($relatedClass, $foreignKey = null, $ownerKey = null)
    {
        $instance = new $relatedClass;
        $foreignKey = $foreignKey ?: strtolower((new \ReflectionClass($instance))->getShortName()) . '_id';
        $ownerKey = $ownerKey ?: $instance->primaryKey;

        // Ensure foreign key value is available
        $foreignValue = $this->attributes[$foreignKey] ?? null;
        
        if (!$foreignValue) {
            return null;
        }

        $table = $instance->getTableName();
        $stmt = static::getDb()->prepare("SELECT * FROM {$table} WHERE {$ownerKey} = :key LIMIT 1");
        $stmt->execute(['key' => $foreignValue]);
        
        $stmt->setFetchMode(PDO::FETCH_CLASS, $relatedClass);
        return $stmt->fetch() ?: null;
    }
}

<?php

declare(strict_types=1);

namespace App\Modules\SuperAdmin\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;
use Throwable;

class ServerSshKey extends Model
{
    /**
     * Central database connection.
     */
    protected $connection = 'central';

    /**
     * Table associated with the model.
     */
    protected $table = 'server_ssh_keys';

    /**
     * Mass assignable attributes.
     *
     * @var list<string>
     */
    protected $fillable = [
        'username',
        'name',
        'public_key',
        'private_key',
        'fingerprint',
        'key_type',
        'usage_count',
        'last_used_at',
    ];

    /**
     * Attribute type casting.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'usage_count' => 'integer',
        'last_used_at' => 'datetime',
    ];

    /**
     * Get the decrypted SSH private key.
     */
    public function getDecryptedPrivateKey(): string
    {
        if (empty($this->private_key)) {
            return '';
        }

        try {
            return Crypt::decryptString((string) $this->private_key);
        } catch (Throwable) {
            return (string) $this->private_key;
        }
    }

    /**
     * Set encrypted private key attribute.
     */
    public function setPrivateKeyAttribute(string $value): void
    {
        $this->attributes['private_key'] = Crypt::encryptString(trim($value));
    }
}

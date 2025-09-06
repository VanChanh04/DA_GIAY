<?php

namespace App\Models\Admin;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Support\Facades\Storage;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name_user',      // Tên cột thực tế trong database
        'email',
        'password',
        'phone',
        'address',
        'roles',          // Tên cột thực tế trong database (enum '1','2')
        'is_locked',      // Cột mới (enum '0','1' hoặc NULL)
        'images_user',
        'email_verified_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    // Accessor để API có thể dùng 'name' nhưng thực tế lấy từ 'name_user'
    public function getNameAttribute()
    {
        return $this->name_user;
    }

    // Mutator để khi set 'name' thì sẽ set vào 'name_user'
    public function setNameAttribute($value)
    {
        $this->attributes['name_user'] = $value;
    }

    // Accessor để API có thể dùng 'role' nhưng thực tế lấy từ 'roles'
    public function getRoleAttribute()
    {
        return (int) $this->roles; // Convert '1' -> 1, '2' -> 2
    }

    // Mutator để khi set 'role' thì sẽ set vào 'roles' (convert int to string)
    public function setRoleAttribute($value)
    {
        $this->attributes['roles'] = (string) $value; // Convert 1 -> '1', 2 -> '2'
    }

    /**
     * Get the full URL for user avatar
     */
    public function getAvatarUrlAttribute(): ?string
    {
        if ($this->images_user) {
            return Storage::url('users/' . $this->images_user);
        }
        return null;
    }

    /**
     * Check if user has avatar and file exists
     */
    public function hasAvatar(): bool
    {
        return !is_null($this->images_user) && Storage::exists('public/users/' . $this->images_user);
    }

    /**
     * Check if user is admin (roles = '2')
     */
    public function isAdmin(): bool
    {
        return $this->roles === '2';
    }

    /**
     * Check if user is customer (roles = '1')
     */
    public function isCustomer(): bool
    {
        return $this->roles === '1';
    }

    /**
     * Check if user is locked
     */
    public function isLocked(): bool
    {
        return $this->is_locked === '1';
    }

    /**
     * Get user status as string
     */
    public function getStatusAttribute(): string
    {
        return $this->isLocked() ? 'locked' : 'unlocked';
    }

    /**
     * Get user status text in Vietnamese
     */
    public function getStatusTextAttribute(): string
    {
        return $this->isLocked() ? 'Đã khóa' : 'Hoạt động';
    }

    /**
     * Get role text in Vietnamese
     */
    public function getRoleTextAttribute(): string
    {
        return $this->roles === '2' ? 'Admin' : 'Khách hàng';
    }

    /**
     * Get display name (prioritize name_user over email)
     */
    public function getDisplayNameAttribute(): string
    {
        return $this->name_user ?: $this->email;
    }

    /**
     * Get user statistics - Phiên bản đơn giản
     */
    public static function getStats(): array
    {
        $totalCustomers = self::where('roles', '1')->count();
        
        // Đếm unlocked customers (NULL hoặc '0')
        $unlockedCustomers = self::where('roles', '1')
                               ->where(function($q) {
                                   $q->whereNull('is_locked')
                                     ->orWhere('is_locked', '0');
                               })
                               ->count();
        
        // Đếm locked customers ('1')
        $lockedCustomers = self::where('roles', '1')
                             ->where('is_locked', '1')
                             ->count();
        
        // Khách hàng trong 30 ngày gần đây
        $recentCustomers = self::where('roles', '1')
                             ->where('created_at', '>=', now()->subDays(30))
                             ->count();
        
        // Khách hàng tháng này
        $thisMonthCustomers = self::where('roles', '1')
                                ->where('created_at', '>=', now()->startOfMonth())
                                ->count();

        $lockedPercentage = $totalCustomers > 0 ? round(($lockedCustomers / $totalCustomers) * 100, 2) : 0;

        return [
            'overview' => [
                'total_customers' => $totalCustomers,
                'unlocked_customers' => $unlockedCustomers,
                'locked_customers' => $lockedCustomers,
                'locked_percentage' => $lockedPercentage
            ],
            'time_stats' => [
                'recent_customers_30_days' => $recentCustomers,
                'this_month_customers' => $thisMonthCustomers
            ]
        ];
    }

    /**
     * Boot method
     */
    protected static function boot()
    {
        parent::boot();

        // Set default values when creating
        static::creating(function ($user) {
            if (is_null($user->roles)) {
                $user->roles = '1'; // Default to customer
            }
            
            // is_locked mặc định là NULL (chưa set trạng thái)
            if (!isset($user->attributes['is_locked'])) {
                $user->attributes['is_locked'] = null;
            }
        });

        // Delete avatar file when user is deleted
        static::deleting(function ($user) {
            if ($user->images_user && Storage::exists('public/users/' . $user->images_user)) {
                Storage::delete('public/users/' . $user->images_user);
            }
        });
    }
}
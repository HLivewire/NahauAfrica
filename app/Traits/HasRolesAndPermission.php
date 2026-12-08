<?php
 namespace App\Traits ;

 use App\Models\Role;
 use App\Models\Permission;

 trait HasRolesAndPermission
 {
     public function roles()
     {
        return $this->belongsToMany(Role::class,'users_roles');
     }

     public function permissions()
     {
         return $this->belongsToMany(Permission::class,'users_permissions');

     }

     public function hasRole($role)
     {
         $assigned = $this->roles;
         if ($assigned && $assigned->isNotEmpty()) {
             return $assigned->contains('slug', $role);
         }

         // Fallback ONLY for legacy users whose user_type has not been migrated into users_roles
         if (isset($this->user_type)) {
             $ut = (int) $this->user_type;
             if (in_array($role, ['super-admin', 'admin'], true) && ($ut === 4 || $ut === 3 || $ut === 1)) {
                 return true;
             }
             if ($role === 'editor' && $ut === 2) {
                 return true;
             }
             if (in_array($role, ['contributor', 'reporter', 'writer'], true) && $ut === 0) {
                 return true;
             }
         }

         return false;
     }

 }



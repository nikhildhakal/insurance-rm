// Shared permission checks (sidebar + router). Frontend checks are UX only;
// the API middleware is the real enforcement.
// Only super_admin bypasses checks; admin is governed by its assigned permissions.
export const isSuperAdmin = (user) =>
  !!user && (user.role_names || [user.role]).includes('super_admin')

// `required`: string | string[] (any-of). Empty/undefined => allowed.
export const hasPermission = (user, required) => {
  if (!required || (Array.isArray(required) && !required.length)) return true
  if (!user) return false
  if (isSuperAdmin(user)) return true
  const owned = user.permissions || []
  return (Array.isArray(required) ? required : [required]).some(p => owned.includes(p))
}

// `roles`: string | string[] (any-of). Checks every role the user has, not just `user.role`
// (which is only one of them for users with several roles).
export const hasRole = (user, roles) => {
  if (!user) return false
  const owned = (user.role_names?.length ? user.role_names : [user.role])
    .filter(Boolean)
    .map(r => String(r).toLowerCase())
  return (Array.isArray(roles) ? roles : [roles]).some(r => owned.includes(String(r).toLowerCase()))
}

// Where each role goes after login (its "home" page).
export const HOME_BY_ROLE = {
  customer: '/customer',
  admin: '/admin',
  team_member: '/team',
}

export function homePathFor(user) {
  return HOME_BY_ROLE[user?.role] ?? '/'
}

// Readable role name for the screen, e.g. "team_member" -> "Team Member".
export function roleLabel(role) {
  return { customer: 'Customer', admin: 'Admin', team_member: 'Team Member' }[role] ?? role
}

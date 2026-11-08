import { Link } from 'react-router-dom'

const STYLES = {
  primary: 'bg-blue-600 text-white hover:bg-blue-700',
  secondary: 'bg-white text-blue-600 border border-blue-600 hover:bg-blue-50',
  dark: 'bg-gray-800 text-white hover:bg-gray-900',
}

/**
 * One button style for the whole site.
 *  <Button to="/register">...</Button>      -> a link to another page
 *  <Button onClick={...}>...</Button>        -> a normal button
 */
export default function Button({ to, variant = 'primary', className = '', children, ...rest }) {
  const classes = `inline-block rounded-md px-5 py-2.5 text-center font-semibold transition disabled:opacity-60 ${STYLES[variant]} ${className}`

  if (to) return <Link to={to} className={classes} {...rest}>{children}</Link>
  return <button className={classes} {...rest}>{children}</button>
}

import useAuth from '../../hooks/useAuth'

// Team member home. The real task list comes in the Task feature.
export default function MyTasks() {
  const { user } = useAuth()

  return (
    <div>
      <h1 className="mb-1 text-2xl font-bold text-gray-800">My Tasks</h1>
      <p className="text-gray-600">Hello {user.name}, tasks assigned to you will appear here.</p>
    </div>
  )
}

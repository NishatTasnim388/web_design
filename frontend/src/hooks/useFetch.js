import { useEffect, useState } from 'react'
import api from '../services/api'

/**
 * Loads data from the API when the page opens.
 *   const { data, loading, error } = useFetch('/services')
 * The API returns { data: [...] }, so `data` here is that list.
 */
export default function useFetch(url) {
  const [data, setData] = useState(null)
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState(null)

  useEffect(() => {
    let cancelled = false // ignore the answer if the user left the page meanwhile
    setLoading(true)
    api.get(url)
      .then((res) => { if (!cancelled) setData(res.data.data) })
      .catch(() => { if (!cancelled) setError('Could not load data. Please try again later.') })
      .finally(() => { if (!cancelled) setLoading(false) })
    return () => { cancelled = true }
  }, [url])

  // setData lets a page replace the data after a change (e.g. the order after "Approve").
  return { data, setData, loading, error }
}

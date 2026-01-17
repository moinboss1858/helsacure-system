import { useEffect, useState } from 'react';
import { useRouter } from 'next/router';
import axios from 'axios';

interface DashboardData {
  total_orders_today: number;
  total_orders_week: number;
  total_products: number;
  recent_orders: any[];
}

export default function Dashboard() {
  const router = useRouter();
  const [data, setData] = useState<DashboardData | null>(null);
  const [message, setMessage] = useState('');

  useEffect(() => {
    const token = localStorage.getItem('adminToken');
    if (!token) {
      router.push('/admin/login');
      return;
    }
    axios
      .get(`${process.env.NEXT_PUBLIC_API_BASE_URL}/admin/dashboard`, {
        headers: { Authorization: `Bearer ${token}` },
      })
      .then((res) => setData(res.data))
      .catch((err) => {
        setMessage(err.response?.data?.message || 'Error fetching dashboard');
      });
  }, [router]);

  return (
    <div style={{ padding: '1rem' }}>
      <h1>Admin Dashboard</h1>
      {message && <p style={{ color: 'red' }}>{message}</p>}
      {!data && !message && <p>Loading...</p>}
      {data && (
        <div>
          <p>Total Orders Today: {data.total_orders_today}</p>
          <p>Total Orders This Week: {data.total_orders_week}</p>
          <p>Total Products: {data.total_products}</p>
          <h3>Recent Orders</h3>
          <ul>
            {data.recent_orders.map((order) => (
              <li key={order.id}>
                #{order.id} - {order.customer_name} ({order.status})
              </li>
            ))}
          </ul>
          <p>
            <a href="/admin/orders">Manage Orders</a> |{' '}
            <a href="/admin/products">Products</a> |{' '}
            <a href="/admin/settings">Settings</a>
          </p>
        </div>
      )}
    </div>
  );
}
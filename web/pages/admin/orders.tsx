import { useEffect, useState } from 'react';
import { useRouter } from 'next/router';
import axios from 'axios';

interface Order {
  id: number;
  customer_name: string;
  status: string;
  created_at: string;
  items: any[];
}

export default function OrdersPage() {
  const router = useRouter();
  const [orders, setOrders] = useState<Order[]>([]);
  const [message, setMessage] = useState('');

  const fetchOrders = () => {
    const token = localStorage.getItem('adminToken');
    if (!token) {
      router.push('/admin/login');
      return;
    }
    axios
      .get(`${process.env.NEXT_PUBLIC_API_BASE_URL}/admin/orders`, {
        headers: { Authorization: `Bearer ${token}` },
      })
      .then((res) => setOrders(res.data.data || res.data))
      .catch((err) => setMessage(err.response?.data?.message || 'Error fetching orders'));
  };

  useEffect(() => {
    fetchOrders();
  }, []);

  const updateStatus = (id: number, status: string) => {
    const token = localStorage.getItem('adminToken');
    axios
      .put(
        `${process.env.NEXT_PUBLIC_API_BASE_URL}/admin/orders/${id}/status`,
        { status },
        { headers: { Authorization: `Bearer ${token}` } }
      )
      .then(() => {
        fetchOrders();
      })
      .catch((err) => setMessage(err.response?.data?.message || 'Error updating status'));
  };

  return (
    <div style={{ padding: '1rem' }}>
      <h1>Orders</h1>
      {message && <p style={{ color: 'red' }}>{message}</p>}
      <table style={{ width: '100%', borderCollapse: 'collapse' }}>
        <thead>
          <tr>
            <th style={{ borderBottom: '1px solid #ccc' }}>ID</th>
            <th style={{ borderBottom: '1px solid #ccc' }}>Customer</th>
            <th style={{ borderBottom: '1px solid #ccc' }}>Status</th>
            <th style={{ borderBottom: '1px solid #ccc' }}>Actions</th>
          </tr>
        </thead>
        <tbody>
          {orders.map((order) => (
            <tr key={order.id}>
              <td>{order.id}</td>
              <td>{order.customer_name}</td>
              <td>{order.status}</td>
              <td>
                <select
                  value={order.status}
                  onChange={(e) => updateStatus(order.id, e.target.value)}
                >
                  <option value="new">new</option>
                  <option value="confirmed">confirmed</option>
                  <option value="delivered">delivered</option>
                  <option value="cancelled">cancelled</option>
                </select>
              </td>
            </tr>
          ))}
        </tbody>
      </table>
    </div>
  );
}
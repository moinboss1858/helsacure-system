import { useState } from 'react';
import axios from 'axios';
import { useRouter } from 'next/router';

export default function ProductsPage() {
  const router = useRouter();
  const [file, setFile] = useState<File | null>(null);
  const [message, setMessage] = useState('');

  const token = typeof window !== 'undefined' ? localStorage.getItem('adminToken') : null;
  if (!token && typeof window !== 'undefined') {
    router.push('/admin/login');
  }

  const handleImport = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!file) {
      setMessage('Please choose a CSV file');
      return;
    }
    const formData = new FormData();
    formData.append('file', file);
    try {
      await axios.post(`${process.env.NEXT_PUBLIC_API_BASE_URL}/admin/products/import`, formData, {
        headers: { Authorization: `Bearer ${token}` },
      });
      setMessage('Import successful');
    } catch (err: any) {
      setMessage(err.response?.data?.message || 'Import failed');
    }
  };

  const handleReindex = async () => {
    try {
      await axios.post(
        `${process.env.NEXT_PUBLIC_API_BASE_URL}/admin/reindex`,
        {},
        { headers: { Authorization: `Bearer ${token}` } }
      );
      setMessage('Reindexing started');
    } catch (err: any) {
      setMessage(err.response?.data?.message || 'Error reindexing');
    }
  };

  return (
    <div style={{ padding: '1rem' }}>
      <h1>Products</h1>
      {message && <p>{message}</p>}
      <form onSubmit={handleImport}>
        <div>
          <label>CSV File</label>
          <input
            type="file"
            accept=".csv"
            onChange={(e) => {
              if (e.target.files && e.target.files.length > 0) {
                setFile(e.target.files[0]);
              }
            }}
          />
        </div>
        <button type="submit" style={{ marginTop: '1rem' }}>
          Import Products
        </button>
      </form>
      <button onClick={handleReindex} style={{ marginTop: '1rem' }}>
        Reindex Products
      </button>
    </div>
  );
}
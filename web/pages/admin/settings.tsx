import { useEffect, useState } from 'react';
import axios from 'axios';
import { useRouter } from 'next/router';

interface Settings {
  [key: string]: any;
}

export default function SettingsPage() {
  const router = useRouter();
  const [settings, setSettings] = useState<Settings>({});
  const [message, setMessage] = useState('');

  const token = typeof window !== 'undefined' ? localStorage.getItem('adminToken') : null;

  useEffect(() => {
    if (!token) {
      router.push('/admin/login');
      return;
    }
    axios
      .get(`${process.env.NEXT_PUBLIC_API_BASE_URL}/admin/settings`, {
        headers: { Authorization: `Bearer ${token}` },
      })
      .then((res) => setSettings(res.data))
      .catch((err) => setMessage(err.response?.data?.message || 'Error loading settings'));
  }, [token, router]);

  const handleSave = async () => {
    try {
      await axios.post(
        `${process.env.NEXT_PUBLIC_API_BASE_URL}/admin/settings`,
        settings,
        { headers: { Authorization: `Bearer ${token}` } }
      );
      setMessage('Settings saved');
    } catch (err: any) {
      setMessage(err.response?.data?.message || 'Error saving settings');
    }
  };

  return (
    <div style={{ padding: '1rem' }}>
      <h1>Settings</h1>
      {message && <p>{message}</p>}
      <div>
        <label>
          Google Analytics ID
          <input
            type="text"
            value={settings['ga_id'] || ''}
            onChange={(e) => setSettings({ ...settings, ga_id: e.target.value })}
            style={{ width: '100%', padding: '8px' }}
          />
        </label>
      </div>
      <div>
        <label>
          Facebook Pixel ID
          <input
            type="text"
            value={settings['fb_pixel_id'] || ''}
            onChange={(e) => setSettings({ ...settings, fb_pixel_id: e.target.value })}
            style={{ width: '100%', padding: '8px' }}
          />
        </label>
      </div>
      <div>
        <label>
          Enable Analytics
          <input
            type="checkbox"
            checked={settings['enable_analytics'] === 'true' || settings['enable_analytics'] === true}
            onChange={(e) => setSettings({ ...settings, enable_analytics: e.target.checked })}
            style={{ marginLeft: '8px' }}
          />
        </label>
      </div>
      <button onClick={handleSave} style={{ marginTop: '1rem' }}>
        Save Settings
      </button>
    </div>
  );
}
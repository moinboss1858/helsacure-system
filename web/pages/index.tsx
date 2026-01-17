import { useState, useEffect } from 'react';
import axios from 'axios';

interface Suggestion {
  id: number;
  full_name: string;
  category: string | null;
  mrp: number | null;
  price: number | null;
  prescription_required: boolean;
}

interface Item {
  id?: number;
  medicine_name: string;
  strength?: string | null;
  quantity: number;
  prescription_required: boolean;
}

export default function Home() {
  const [query, setQuery] = useState('');
  const [suggestions, setSuggestions] = useState<Suggestion[]>([]);
  const [items, setItems] = useState<Item[]>([]);
  const [selectedIndex, setSelectedIndex] = useState<number | null>(null);
  const [customerName, setCustomerName] = useState('');
  const [phone, setPhone] = useState('');
  const [address, setAddress] = useState({ block: '', road: '', house: '', flat: '' });
  const [notes, setNotes] = useState('');
  const [prescriptionFile, setPrescriptionFile] = useState<File | null>(null);
  const [message, setMessage] = useState('');

  // Debounce the search query
  useEffect(() => {
    const delay = setTimeout(() => {
      if (query.length > 0) {
        axios
          .get(`${process.env.NEXT_PUBLIC_API_BASE_URL}/search`, {
            params: { q: query },
          })
          .then((res) => {
            setSuggestions(res.data);
          })
          .catch((err) => {
            console.error(err);
            setSuggestions([]);
          });
      } else {
        setSuggestions([]);
      }
    }, 300);
    return () => clearTimeout(delay);
  }, [query]);

  const addItem = (s: Suggestion) => {
    setItems([
      ...items,
      {
        id: s.id,
        medicine_name: s.full_name,
        strength: null,
        quantity: 1,
        prescription_required: s.prescription_required,
      },
    ]);
    setQuery('');
    setSuggestions([]);
  };

  const removeItem = (index: number) => {
    const newItems = items.filter((_, i) => i !== index);
    setItems(newItems);
  };

  const handleQuantityChange = (index: number, value: number) => {
    const newItems = [...items];
    newItems[index].quantity = value;
    setItems(newItems);
  };

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!customerName || !phone || items.length === 0) {
      setMessage('Please fill all required fields and add at least one medicine');
      return;
    }
    const data = new FormData();
    data.append('customer_name', customerName);
    data.append('phone', phone);
    data.append('address[block]', address.block);
    data.append('address[road]', address.road);
    data.append('address[house]', address.house);
    data.append('address[flat]', address.flat);
    data.append('notes', notes);
    items.forEach((item, index) => {
      if (item.id) {
        data.append(`items[${index}][product_id]`, String(item.id));
      }
      data.append(`items[${index}][medicine_name]`, item.medicine_name);
      if (item.strength) data.append(`items[${index}][strength]`, item.strength);
      data.append(`items[${index}][quantity]`, String(item.quantity));
    });
    if (prescriptionFile) {
      data.append('prescription', prescriptionFile);
    }
    try {
      const res = await axios.post(
        `${process.env.NEXT_PUBLIC_API_BASE_URL}/orders`,
        data,
        {
          headers: { 'Content-Type': 'multipart/form-data' },
        }
      );
      setMessage(`Order placed successfully! Order ID: ${res.data.id}`);
      setItems([]);
    } catch (err: any) {
      setMessage(err.response?.data?.message || 'Error placing order');
    }
  };

  // Determine if any item requires a prescription
  const anyPrescriptionRequired = items.some((i) => i.prescription_required);

  return (
    <div style={{ maxWidth: '600px', margin: '0 auto', padding: '1rem' }}>
      <h1>HelsaCure Medicine Order</h1>
      {message && <p style={{ color: 'green' }}>{message}</p>}
      <div>
        <label htmlFor="search">Search for medicine:</label>
        <input
          id="search"
          type="text"
          value={query}
          onChange={(e) => setQuery(e.target.value)}
          placeholder="Type to search..."
          autoComplete="off"
          style={{ width: '100%', padding: '8px' }}
        />
        {suggestions.length > 0 && (
          <ul style={{ border: '1px solid #ddd', listStyle: 'none', padding: 0, maxHeight: '200px', overflowY: 'auto' }}>
            {suggestions.map((s, idx) => (
              <li
                key={s.id}
                style={{ padding: '8px', cursor: 'pointer' }}
                onClick={() => addItem(s)}
              >
                {s.full_name}
                {s.price && (
                  <span style={{ float: 'right', color: '#888' }}>
                    {s.price.toFixed(2)}
                  </span>
                )}
              </li>
            ))}
          </ul>
        )}
      </div>
      {items.length > 0 && (
        <div style={{ marginTop: '1rem' }}>
          <h3>Selected Medicines</h3>
          <ul style={{ listStyle: 'none', padding: 0 }}>
            {items.map((item, index) => (
              <li key={index} style={{ marginBottom: '8px' }}>
                {item.medicine_name} &times;{' '}
                <input
                  type="number"
                  min={1}
                  value={item.quantity}
                  onChange={(e) => handleQuantityChange(index, parseInt(e.target.value))}
                  style={{ width: '60px' }}
                />
                <button type="button" onClick={() => removeItem(index)} style={{ marginLeft: '8px' }}>
                  Remove
                </button>
              </li>
            ))}
          </ul>
        </div>
      )}
      {items.length === 0 && (
        <p style={{ marginTop: '1rem' }}>No medicines selected yet. Start typing to add.</p>
      )}
      <form onSubmit={handleSubmit} style={{ marginTop: '1rem' }}>
        <h3>Customer Information</h3>
        <div>
          <label>Name*</label>
          <input
            type="text"
            value={customerName}
            onChange={(e) => setCustomerName(e.target.value)}
            required
            style={{ width: '100%', padding: '8px' }}
          />
        </div>
        <div>
          <label>Phone*</label>
          <input
            type="text"
            value={phone}
            onChange={(e) => setPhone(e.target.value)}
            required
            style={{ width: '100%', padding: '8px' }}
          />
        </div>
        <div>
          <label>Address</label>
          <input
            type="text"
            placeholder="Block"
            value={address.block}
            onChange={(e) => setAddress({ ...address, block: e.target.value })}
            style={{ width: '100%', padding: '8px' }}
          />
          <input
            type="text"
            placeholder="Road"
            value={address.road}
            onChange={(e) => setAddress({ ...address, road: e.target.value })}
            style={{ width: '100%', padding: '8px', marginTop: '4px' }}
          />
          <input
            type="text"
            placeholder="House"
            value={address.house}
            onChange={(e) => setAddress({ ...address, house: e.target.value })}
            style={{ width: '100%', padding: '8px', marginTop: '4px' }}
          />
          <input
            type="text"
            placeholder="Flat"
            value={address.flat}
            onChange={(e) => setAddress({ ...address, flat: e.target.value })}
            style={{ width: '100%', padding: '8px', marginTop: '4px' }}
          />
        </div>
        <div>
          <label>Notes</label>
          <textarea
            value={notes}
            onChange={(e) => setNotes(e.target.value)}
            style={{ width: '100%', padding: '8px' }}
          />
        </div>
        {anyPrescriptionRequired && (
          <div>
            <label>Prescription Upload*</label>
            <input
              type="file"
              required
              accept="image/*,application/pdf"
              onChange={(e) => {
                if (e.target.files && e.target.files.length > 0) {
                  setPrescriptionFile(e.target.files[0]);
                }
              }}
            />
          </div>
        )}
        {!anyPrescriptionRequired && (
          <div>
            <label>Prescription Upload (Optional)</label>
            <input
              type="file"
              accept="image/*,application/pdf"
              onChange={(e) => {
                if (e.target.files && e.target.files.length > 0) {
                  setPrescriptionFile(e.target.files[0]);
                }
              }}
            />
          </div>
        )}
        <button type="submit" style={{ marginTop: '1rem', padding: '10px 20px' }}>
          Place Order
        </button>
      </form>
    </div>
  );
}
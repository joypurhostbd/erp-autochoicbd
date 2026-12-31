import React, { useState, useEffect } from 'react';
import api from '../../services/api';

function StockLedger() {
    const [entries, setEntries] = useState([]);
    const [loading, setLoading] = useState(true);

    useEffect(() => {
        fetchEntries();
    }, []);

    const fetchEntries = async () => {
        try {
            const response = await api.get('/stock-ledger?per_page=20');
            setEntries(response.data.data || response.data.pagination?.data || []);
        } catch (error) {
            console.error('Error fetching stock ledger:', error);
        } finally {
            setLoading(false);
        }
    };

    const getTypeColor = (type) => {
        const colors = {
            in: 'bg-green-100 text-green-800',
            out: 'bg-red-100 text-red-800',
            adjustment: 'bg-yellow-100 text-yellow-800',
            transfer: 'bg-blue-100 text-blue-800',
        };
        return colors[type] || 'bg-gray-100 text-gray-800';
    };

    if (loading) {
        return <div className="text-center py-12">Loading...</div>;
    }

    return (
        <div className="px-4 sm:px-6 lg:px-8">
            <div className="sm:flex sm:items-center">
                <div className="sm:flex-auto">
                    <h1 className="text-2xl font-semibold text-gray-900">Stock Ledger</h1>
                    <p className="mt-2 text-sm text-gray-700">Stock transaction history</p>
                </div>
            </div>

            <div className="mt-8 flex flex-col">
                <div className="-my-2 -mx-4 overflow-x-auto sm:-mx-6 lg:-mx-8">
                    <div className="inline-block min-w-full py-2 align-middle md:px-6 lg:px-8">
                        <div className="overflow-hidden shadow ring-1 ring-black ring-opacity-5 md:rounded-lg">
                            <table className="min-w-full divide-y divide-gray-300">
                                <thead className="bg-gray-50">
                                    <tr>
                                        <th className="py-3.5 pl-4 pr-3 text-left text-sm font-semibold text-gray-900 sm:pl-6">Date</th>
                                        <th className="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">Product</th>
                                        <th className="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">Warehouse</th>
                                        <th className="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">Type</th>
                                        <th className="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">Quantity</th>
                                        <th className="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">Unit Cost</th>
                                        <th className="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">Balance</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-gray-200 bg-white">
                                    {entries.length > 0 ? (
                                        entries.map((entry) => (
                                            <tr key={entry.id}>
                                                <td className="whitespace-nowrap py-4 pl-4 pr-3 text-sm text-gray-500 sm:pl-6">
                                                    {new Date(entry.transaction_date).toLocaleDateString()}
                                                </td>
                                                <td className="whitespace-nowrap px-3 py-4 text-sm font-medium text-gray-900">
                                                    {entry.product?.name || 'N/A'}
                                                </td>
                                                <td className="whitespace-nowrap px-3 py-4 text-sm text-gray-500">
                                                    {entry.warehouse?.name || 'N/A'}
                                                </td>
                                                <td className="whitespace-nowrap px-3 py-4 text-sm">
                                                    <span className={`inline-flex rounded-full px-2 text-xs font-semibold leading-5 ${getTypeColor(entry.transaction_type)}`}>
                                                        {(entry.transaction_type || '').charAt(0).toUpperCase() + (entry.transaction_type || '').slice(1)}
                                                    </span>
                                                </td>
                                                <td className={`whitespace-nowrap px-3 py-4 text-sm ${entry.quantity < 0 ? 'text-red-600' : 'text-green-600'}`}>
                                                    {entry.quantity > 0 ? '+' : ''}{parseFloat(entry.quantity || 0).toFixed(2)}
                                                </td>
                                                <td className="whitespace-nowrap px-3 py-4 text-sm text-gray-500">
                                                    {parseFloat(entry.unit_cost || 0).toFixed(2)} BDT
                                                </td>
                                                <td className="whitespace-nowrap px-3 py-4 text-sm font-medium text-gray-900">
                                                    {parseFloat(entry.balance_quantity || 0).toFixed(2)}
                                                </td>
                                            </tr>
                                        ))
                                    ) : (
                                        <tr>
                                            <td colSpan="7" className="px-6 py-4 text-center text-gray-500">No stock ledger entries found</td>
                                        </tr>
                                    )}
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    );
}

export default StockLedger;





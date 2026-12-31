import React, { useState, useEffect } from 'react';
import api from '../../services/api';
import LoadingSpinner from '../LoadingSpinner';
import ErrorMessage from '../ErrorMessage';

function Dashboard() {
    const [stats, setStats] = useState({
        products: 0,
        customers: 0,
        suppliers: 0,
        warehouses: 0,
        sales_orders: 0,
        purchase_orders: 0,
        low_stock_products: 0,
    });
    const [recentSales, setRecentSales] = useState([]);
    const [recentPurchases, setRecentPurchases] = useState([]);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState(null);

    useEffect(() => {
        fetchDashboardData();
    }, []);

    const fetchDashboardData = async () => {
        try {
            setError(null);
            // Fetch stats - handle both paginated and non-paginated responses
            const [productsRes, customersRes, suppliersRes, warehousesRes, salesRes, purchasesRes] = await Promise.all([
                api.get('/products?per_page=1').catch(() => ({ data: { data: [] } })),
                api.get('/customers?per_page=1').catch(() => ({ data: { data: [] } })),
                api.get('/suppliers?per_page=1').catch(() => ({ data: { data: [] } })),
                api.get('/warehouses?per_page=1').catch(() => ({ data: { data: [] } })),
                api.get('/sales-orders?per_page=10&status=completed').catch(() => ({ data: { data: [] } })),
                api.get('/purchase-orders?per_page=10').catch(() => ({ data: { data: [] } })),
            ]);

            setStats({
                products: productsRes.data?.pagination?.total || productsRes.data?.data?.length || 0,
                customers: customersRes.data?.pagination?.total || customersRes.data?.data?.length || 0,
                suppliers: suppliersRes.data?.pagination?.total || suppliersRes.data?.data?.length || 0,
                warehouses: warehousesRes.data?.pagination?.total || warehousesRes.data?.data?.length || 0,
                sales_orders: salesRes.data?.pagination?.total || salesRes.data?.data?.length || 0,
                purchase_orders: purchasesRes.data?.pagination?.total || purchasesRes.data?.data?.length || 0,
                low_stock_products: 0, // Would need a specific endpoint
            });

            setRecentSales(salesRes.data?.data || salesRes.data?.pagination?.data || []);
            setRecentPurchases(purchasesRes.data?.data || purchasesRes.data?.pagination?.data || []);
        } catch (error) {
            console.error('Error fetching dashboard data:', error);
            setError(error.response?.data?.message || 'Failed to load dashboard data');
        } finally {
            setLoading(false);
        }
    };

    if (loading) {
        return <LoadingSpinner text="Loading dashboard..." />;
    }

    if (error) {
        return (
            <div className="px-4 sm:px-6 lg:px-8">
                <ErrorMessage message={error} onRetry={fetchDashboardData} />
            </div>
        );
    }

    return (
        <div className="px-4 sm:px-6 lg:px-8">
            <div className="sm:flex sm:items-center">
                <div className="sm:flex-auto">
                    <h1 className="text-2xl font-semibold text-gray-900">Dashboard</h1>
                    <p className="mt-2 text-sm text-gray-700">Overview of your POS system</p>
                </div>
            </div>

            {/* Stats */}
            <div className="mt-8 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
                <StatCard
                    icon="📦"
                    label="Products"
                    value={stats.products}
                />
                <StatCard
                    icon="👥"
                    label="Customers"
                    value={stats.customers}
                />
                <StatCard
                    icon="📄"
                    label="Sales Orders"
                    value={stats.sales_orders}
                />
                <StatCard
                    icon="⚠️"
                    label="Low Stock"
                    value={stats.low_stock_products}
                    isWarning
                />
            </div>

            {/* Recent Sales Orders */}
            <div className="mt-8">
                <h2 className="text-lg font-medium text-gray-900 mb-4">Recent Sales Orders</h2>
                <div className="bg-white shadow overflow-hidden sm:rounded-md">
                    <ul className="divide-y divide-gray-200">
                        {recentSales.length > 0 ? (
                            recentSales.map((order) => (
                                <OrderItem key={order.id} order={order} type="sales" />
                            ))
                        ) : (
                            <li className="px-4 py-4 text-center text-gray-500">No sales orders yet</li>
                        )}
                    </ul>
                </div>
            </div>

            {/* Recent Purchase Orders */}
            <div className="mt-8">
                <h2 className="text-lg font-medium text-gray-900 mb-4">Recent Purchase Orders</h2>
                <div className="bg-white shadow overflow-hidden sm:rounded-md">
                    <ul className="divide-y divide-gray-200">
                        {recentPurchases.length > 0 ? (
                            recentPurchases.map((order) => (
                                <OrderItem key={order.id} order={order} type="purchase" />
                            ))
                        ) : (
                            <li className="px-4 py-4 text-center text-gray-500">No purchase orders yet</li>
                        )}
                    </ul>
                </div>
            </div>
        </div>
    );
}

function StatCard({ icon, label, value, isWarning = false }) {
    return (
        <div className="bg-white overflow-hidden shadow rounded-lg">
            <div className="p-5">
                <div className="flex items-center">
                    <div className="flex-shrink-0 text-2xl">{icon}</div>
                    <div className="ml-5 w-0 flex-1">
                        <dl>
                            <dt className="text-sm font-medium text-gray-500 truncate">{label}</dt>
                            <dd className={`text-lg font-medium ${isWarning ? 'text-red-600' : 'text-gray-900'}`}>
                                {value.toLocaleString()}
                            </dd>
                        </dl>
                    </div>
                </div>
            </div>
        </div>
    );
}

function OrderItem({ order, type }) {
    const statusColors = {
        completed: 'bg-green-100 text-green-800',
        received: 'bg-green-100 text-green-800',
        approved: 'bg-blue-100 text-blue-800',
        pending: 'bg-yellow-100 text-yellow-800',
        cancelled: 'bg-red-100 text-red-800',
    };

    const status = order.status || 'pending';
    const statusClass = statusColors[status] || 'bg-gray-100 text-gray-800';

    return (
        <li>
            <div className="px-4 py-4 sm:px-6">
                <div className="flex items-center justify-between">
                    <div className="flex items-center">
                        <p className="text-sm font-medium text-indigo-600 truncate">
                            {type === 'sales' ? order.order_number : order.po_number}
                        </p>
                        <p className="ml-2 flex-shrink-0 text-sm text-gray-500">
                            {type === 'sales' 
                                ? (order.customer?.name || 'Walk-in')
                                : (order.supplier?.name || 'N/A')
                            }
                        </p>
                    </div>
                    <div className="ml-2 flex-shrink-0 flex">
                        <span className={`px-2 inline-flex text-xs leading-5 font-semibold rounded-full ${statusClass}`}>
                            {status.replace('_', ' ').replace(/\b\w/g, l => l.toUpperCase())}
                        </span>
                    </div>
                </div>
                <div className="mt-2 sm:flex sm:justify-between">
                    <div className="sm:flex">
                        <p className="flex items-center text-sm text-gray-500">
                            {order.warehouse?.name || 'N/A'}
                        </p>
                    </div>
                    <div className="mt-2 flex items-center text-sm text-gray-500 sm:mt-0">
                        <p className="text-sm font-medium text-gray-900">
                            {parseFloat(order.total_amount || 0).toLocaleString('en-US', {
                                minimumFractionDigits: 2,
                                maximumFractionDigits: 2
                            })} BDT
                        </p>
                    </div>
                </div>
            </div>
        </li>
    );
}

export default Dashboard;

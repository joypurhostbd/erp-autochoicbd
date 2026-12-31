import React from 'react';
import { Routes, Route, Navigate } from 'react-router-dom';
import Layout from './Layout';
import ProtectedRoute from './ProtectedRoute';
import Login from './pages/Login';
import Register from './pages/Register';
import Dashboard from './pages/Dashboard';
import Products from './pages/Products';
import Categories from './pages/Categories';
import Customers from './pages/Customers';
import Suppliers from './pages/Suppliers';
import Warehouses from './pages/Warehouses';
import SalesOrders from './pages/SalesOrders';
import PurchaseOrders from './pages/PurchaseOrders';
import StockLedger from './pages/StockLedger';
import { useAuth } from '../contexts/AuthContext';

function PublicRoute({ children }) {
    const { isAuthenticated, loading } = useAuth();

    if (loading) {
        return <div className="min-h-screen flex items-center justify-center">Loading...</div>;
    }

    if (isAuthenticated) {
        return <Navigate to="/" replace />;
    }

    return children;
}

function App() {
    console.log('App component rendering');
    
    return (
        <Routes>
            {/* Public routes */}
            <Route
                path="/login"
                element={
                    <PublicRoute>
                        <Login />
                    </PublicRoute>
                }
            />
            <Route
                path="/register"
                element={
                    <PublicRoute>
                        <Register />
                    </PublicRoute>
                }
            />

            {/* Protected routes */}
            <Route
                path="/"
                element={
                    <ProtectedRoute>
                        <Layout>
                            <Dashboard />
                        </Layout>
                    </ProtectedRoute>
                }
            />
            <Route
                path="/products"
                element={
                    <ProtectedRoute>
                        <Layout>
                            <Products />
                        </Layout>
                    </ProtectedRoute>
                }
            />
            <Route
                path="/categories"
                element={
                    <ProtectedRoute>
                        <Layout>
                            <Categories />
                        </Layout>
                    </ProtectedRoute>
                }
            />
            <Route
                path="/customers"
                element={
                    <ProtectedRoute>
                        <Layout>
                            <Customers />
                        </Layout>
                    </ProtectedRoute>
                }
            />
            <Route
                path="/suppliers"
                element={
                    <ProtectedRoute>
                        <Layout>
                            <Suppliers />
                        </Layout>
                    </ProtectedRoute>
                }
            />
            <Route
                path="/warehouses"
                element={
                    <ProtectedRoute>
                        <Layout>
                            <Warehouses />
                        </Layout>
                    </ProtectedRoute>
                }
            />
            <Route
                path="/sales-orders"
                element={
                    <ProtectedRoute>
                        <Layout>
                            <SalesOrders />
                        </Layout>
                    </ProtectedRoute>
                }
            />
            <Route
                path="/purchase-orders"
                element={
                    <ProtectedRoute>
                        <Layout>
                            <PurchaseOrders />
                        </Layout>
                    </ProtectedRoute>
                }
            />
            <Route
                path="/stock-ledger"
                element={
                    <ProtectedRoute>
                        <Layout>
                            <StockLedger />
                        </Layout>
                    </ProtectedRoute>
                }
            />

            {/* Catch all - redirect to home */}
            <Route path="*" element={<Navigate to="/" replace />} />
        </Routes>
    );
}

export default App;


import { StrictMode } from 'react';
import { createRoot } from 'react-dom/client';
import { BrowserRouter } from 'react-router-dom';
import { AuthProvider } from './contexts/AuthContext';
import App from './components/App';
import ErrorBoundary from './components/ErrorBoundary';

// Global error handler
window.addEventListener('error', (event) => {
    console.error('Global error:', event.error);
    const container = document.getElementById('app');
    if (container) {
        container.innerHTML = `
            <div style="padding: 20px; text-align: center; color: red; font-family: Arial, sans-serif;">
                <h2>JavaScript Error</h2>
                <p><strong>${event.error?.message || 'Unknown error'}</strong></p>
                <pre style="text-align: left; background: #f5f5f5; padding: 10px; margin-top: 10px; overflow: auto;">${event.error?.stack || ''}</pre>
                <button onclick="window.location.reload()" style="margin-top: 20px; padding: 10px 20px; background: #4F46E5; color: white; border: none; border-radius: 4px; cursor: pointer;">
                    Reload Page
                </button>
            </div>
        `;
    }
});

// Unhandled promise rejection handler
window.addEventListener('unhandledrejection', (event) => {
    console.error('Unhandled promise rejection:', event.reason);
});

// Debug logging
console.log('React app.jsx loaded');
console.log('Container element:', document.getElementById('app'));

const container = document.getElementById('app');

if (container) {
    console.log('Container found, creating root...');
    
    // Clear any existing content
    container.innerHTML = '';
    
    const root = createRoot(container);

    try {
        root.render(
            <StrictMode>
                <ErrorBoundary>
                    <BrowserRouter>
                        <AuthProvider>
                            <App />
                        </AuthProvider>
                    </BrowserRouter>
                </ErrorBoundary>
            </StrictMode>
        );
        console.log('React app rendered successfully');
    } catch (error) {
        console.error('Error rendering React app:', error);
        container.innerHTML = `
            <div style="padding: 20px; text-align: center; color: red; font-family: Arial, sans-serif;">
                <h2>React Rendering Error</h2>
                <p><strong>${error.message}</strong></p>
                <pre style="text-align: left; background: #f5f5f5; padding: 10px; margin-top: 10px; overflow: auto;">${error.stack}</pre>
                <button onclick="window.location.reload()" style="margin-top: 20px; padding: 10px 20px; background: #4F46E5; color: white; border: none; border-radius: 4px; cursor: pointer;">
                    Reload Page
                </button>
            </div>
        `;
    }
}

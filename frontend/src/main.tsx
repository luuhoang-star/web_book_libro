import React, { StrictMode } from "react";
import ReactDOM from "react-dom/client";
import { BrowserRouter } from "react-router-dom";
import { Provider } from "react-redux";
import { store } from "./store/auth/store";

// Global Assets & Styles
import "./assets/js/jquery-3.7.1.min.js";
import "./assets/js/bootstrap.bundle.min.js";
import "./assets/js/jquery.counterup.min.js";
import "./assets/js/jquery.magnific-popup.min.js";
import "./assets/js/jquery.meanmenu.min.js";
import "./assets/js/jquery.nice-select.min.js";
import "./assets/js/jquery.waypoints.js";
import "./assets/js/main.js";
import "./assets/js/swiper-bundle.min.js";
import "./assets/js/viewport.jquery.js";
import "./assets/css/bootstrap.min.css";
import "./assets/css/main.css";
import "./assets/css/swiper-bundle.min.css";
import "./assets/css/animate.css";
import "./assets/css/icomoon.css";
import "./assets/css/magnific-popup.css";
import "./assets/css/meanmenu.css";
import "./assets/css/nice-select.css";
import "./assets/css/all.min.css";
import "./index.css";

// App Component
import App from "./App";

// Context Providers
import AdminUserProvider from "./context/UserAdmin";
import AuthorProvider from "./context/Author";
import AuthProvider from "./context/Auth";
import CartProvider from "./context/Cart";
import CategoryProvider from "./context/Category";
import CheckoutProvider from "./context/Checkout";
import CoverProvider from "./context/Cover";
import CustomerUserProvider from "./context/UserCustomer";
import GenreProvider from "./context/Genre";
import LanguageProvider from "./context/Language";
import OrderProvider from "./context/Order";
import OrderStatusProvider from "./context/OrderStatus";
import ProductProvider from "./context/Product";
import ProductVariantProvider from "./context/ProductVariants";
import PublisherProvider from "./context/Publisher";
import ReviewProvider from "./context/Review";
import StatisticsProvider from "./context/Statistics";
import VnPayProvider from "./context/VnPay";
import VoucherProvider from "./context/Voucher";

// Helper function để compose nhiều providers gọn gàng và tránh Callback Hell
const composeProviders = (...providers: React.FC<{ children: React.ReactNode }>[]) => {
  return ({ children }: { children: React.ReactNode }) =>
    providers.reduceRight(
      (acc, ProviderComponent) => <ProviderComponent>{acc}</ProviderComponent>,
      children
    );
};

const AllProviders = composeProviders(
  CartProvider,
  PublisherProvider,
  CategoryProvider,
  AuthorProvider,
  LanguageProvider,
  GenreProvider,
  ProductVariantProvider,
  ProductProvider,
  CheckoutProvider,
  VoucherProvider,
  VnPayProvider,
  StatisticsProvider,
  CoverProvider,
  OrderStatusProvider,
  OrderProvider,
  AdminUserProvider,
  CustomerUserProvider,
  AuthProvider,
  ReviewProvider
);

ReactDOM.createRoot(document.getElementById("root")!).render(
  <Provider store={store}>
    <BrowserRouter>
      <AllProviders>
        <StrictMode>
          <App />
        </StrictMode>
      </AllProviders>
    </BrowserRouter>
  </Provider>
);

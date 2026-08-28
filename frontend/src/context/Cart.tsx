import { createContext, useContext, useState, useEffect, useMemo } from "react";
import { ICartItem, ICartContext } from "../interfaces/Cart";
import { IProductVariant } from "../interfaces/ProductVariants";

type Props = {
  children: React.ReactNode;
};

export const CartContext = createContext<ICartContext | undefined>(undefined);

const CartProvider = ({ children }: Props) => {
  const [cartItems, setCartItems] = useState<ICartItem[]>(() => {
    try {
      const savedCart = localStorage.getItem("cart");
      return savedCart ? JSON.parse(savedCart) : [];
    } catch (error) {
      console.error("Lỗi khi đọc giỏ hàng từ localStorage:", error);
      return [];
    }
  });

  const [message, setMessage] = useState<string>("");

  useEffect(() => {
    const timeout = setTimeout(() => {
      try {
        localStorage.setItem("cart", JSON.stringify(cartItems));
      } catch (error) {
        console.error("Lỗi khi lưu giỏ hàng vào localStorage:", error);
      }
    }, 500);
    return () => clearTimeout(timeout);
  }, [cartItems]);

  const showNotification = (msg: string) => {
    setMessage(msg);
    setTimeout(() => setMessage(""), 3000);
  };

  const addToCart = (variant: IProductVariant, quantity: number = 1) => {
    if (!variant.id) {
      showNotification("Sản phẩm không hợp lệ!");
      return;
    }
    if (quantity < 1) {
      showNotification("Số lượng phải lớn hơn 0!");
      return;
    }
    if (quantity > variant.quantity) {
      showNotification("Số lượng vượt quá tồn kho hiện có!");
      return;
    }

    setCartItems((prevItems) => {
      const existingItem = prevItems.find((item) => item.id === variant.id);

      if (existingItem) {
        const newQuantity = existingItem.cartQuantity + quantity;
        if (newQuantity > variant.quantity) {
          showNotification("Số lượng vượt quá tồn kho hiện có!");
          return prevItems;
        }
        showNotification("Đã cập nhật số lượng sách trong giỏ hàng!");
        return prevItems.map((item) =>
          item.id === variant.id ? { ...item, cartQuantity: newQuantity } : item
        );
      } else {
        const newItem: ICartItem = {
          ...variant,
          cartQuantity: quantity,
          isSelected: false,
        };
        showNotification("Đã thêm sách vào giỏ hàng!");
        return [...prevItems, newItem];
      }
    });
  };

  const removeFromCart = (variantId: number) => {
    setCartItems((prevItems) => {
      const updatedCart = prevItems.filter((item) => item.id !== variantId);
      showNotification("Đã xóa sản phẩm khỏi giỏ hàng!");
      return updatedCart;
    });
  };

  const updateCartQuantity = (variantId: number, quantity: number) => {
    if (quantity < 1) {
      removeFromCart(variantId);
      showNotification("Sản phẩm đã được xóa do số lượng nhỏ hơn 1!");
      return;
    }

    setCartItems((prevItems) => {
      const item = prevItems.find((item) => item.id === variantId);
      if (!item) return prevItems;

      if (quantity > item.quantity) {
        showNotification("Số lượng vượt quá tồn kho!");
        return prevItems;
      }

      showNotification("Số lượng sản phẩm đã được cập nhật!");
      return prevItems.map((item) =>
        item.id === variantId ? { ...item, cartQuantity: quantity } : item
      );
    });
  };

  const toggleItemSelection = (variantId: number) => {
    setCartItems((prevItems) =>
      prevItems.map((item) =>
        item.id === variantId ? { ...item, isSelected: !item.isSelected } : item
      )
    );
  };

  const selectAllItems = () => {
    setCartItems((prevItems) =>
      prevItems.map((item) => ({ ...item, isSelected: true }))
    );
  };

  const deselectAllItems = () => {
    setCartItems((prevItems) =>
      prevItems.map((item) => ({ ...item, isSelected: false }))
    );
  };

  const clearCart = () => {
    setCartItems([]);
  };

  const totalItems = useMemo(
    () => cartItems.reduce((sum, item) => sum + item.cartQuantity, 0),
    [cartItems]
  );

  const totalPrice = useMemo(
    () =>
      cartItems.reduce((sum, item) => {
        if (!item.isSelected) return sum;
        const itemPrice =
          item.promotion && item.promotion > 0 && item.promotion < item.price
            ? item.promotion
            : (item.price || 0);
        return sum + item.cartQuantity * itemPrice;
      }, 0),
    [cartItems]
  );

  const contextValue: ICartContext = {
    cartItems,
    totalItems,
    totalPrice,
    addToCart,
    removeFromCart,
    updateCartQuantity,
    toggleItemSelection,
    selectAllItems,
    deselectAllItems,
    clearCart,
    message,
  };

  return (
    <CartContext.Provider value={contextValue}>
      {message && (
        <div
          className="cart-message"
          style={{
            position: "fixed",
            top: 20,
            right: 20,
            padding: 10,
            background: "#fff",
            border: "1px solid #10B981",
            borderRadius: 8,
            boxShadow: "0 4px 6px rgba(0,0,0,0.1)",
            zIndex: 9999,
          }}
        >
          {message}
        </div>
      )}
      {children}
    </CartContext.Provider>
  );
};

export const useCart = () => {
  const context = useContext(CartContext);
  if (!context) {
    throw new Error("useCart must be used within a CartProvider");
  }
  return context;
};

export default CartProvider;

import React from "react";

export interface ISelectOption {
  value: string | number;
  label: string;
}

export interface ISelectProps extends React.SelectHTMLAttributes<HTMLSelectElement> {
  options: ISelectOption[];
  label?: string;
}

export const Select: React.FC<ISelectProps> = ({
  options,
  label,
  className = "",
  ...props
}) => {
  return (
    <div className="flex flex-col">
      {label && <label className="text-sm font-medium text-gray-600 mb-1">{label}</label>}
      <select
        className={`border rounded-lg px-4 py-2 text-gray-700 focus:ring-2 focus:ring-emerald-400 focus:outline-none ${className}`}
        {...props}
      >
        {options.map((option) => (
          <option key={option.value} value={option.value}>
            {option.label}
          </option>
        ))}
      </select>
    </div>
  );
};

export default Select;

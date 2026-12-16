export default function FieldError({ errors, name }) {
  if (!errors?.[name]) return null
  return <small className="field-error">{errors[name][0]}</small>
}

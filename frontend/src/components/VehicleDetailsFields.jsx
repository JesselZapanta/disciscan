import { Car } from 'lucide-react'
import { Input } from '@/components/ui/input'
import { Switch } from '@/components/ui/switch'
import { RadioGroup, RadioGroupItem } from '@/components/ui/radio-group'
import { Select, SelectTrigger, SelectValue, SelectContent, SelectItem } from '@/components/ui/select'
import { genders } from '@/constants/visitor'

const vehicleFields = ['plate_number', 'driver_name', 'driver_age', 'driver_gender', 'passenger_count']
const driverFields = ['driver_name', 'driver_age', 'driver_gender']

export default function VehicleDetailsFields({ form, errors = {}, onChange, compact = false }) {
  const withVehicle = Boolean(form.with_vehicle)
  const visitorDrives = form.driver_is_visitor !== false

  const inputClass = compact
    ? 'h-11 sm:h-9 text-sm bg-secondary border-border rounded-md'
    : 'h-auto bg-secondary border-border rounded px-4 py-3 placeholder:text-muted-foreground/60'

  const selectClass = compact
    ? 'w-full h-11 sm:h-9 bg-secondary border-border rounded-md text-sm text-muted-foreground'
    : 'w-full h-auto! bg-secondary border-border rounded px-4 py-3 text-sm text-muted-foreground'

  const labelClass = compact
    ? 'block text-[10px] font-mono uppercase tracking-widest text-muted-foreground'
    : 'block text-xs font-mono text-muted-foreground uppercase tracking-wide'

  const errorClass = compact
    ? 'min-h-[0.9rem] text-[11px] text-status-flagged'
    : 'min-h-[1rem] text-xs text-destructive mt-1'

  const fieldGap = compact ? 'space-y-1.5' : 'space-y-2'
  const gridGap = compact ? 'gap-x-4 gap-y-3' : 'gap-4'

  function setField(field) {
    return (value) => onChange(field)(value)
  }

  function clearFields(fields) {
    fields.forEach((field) => setField(field)(''))
  }

  function handleWithVehicle(next) {
    setField('with_vehicle')(next)

    if (!next) {
      clearFields(vehicleFields)
      setField('driver_is_visitor')(true)
      setField('passenger_count')(0)
      return
    }

    if (form.passenger_count === '' || form.passenger_count === null || form.passenger_count === undefined) {
      setField('passenger_count')(0)
    }
  }

  function handleDriver(isVisitor) {
    setField('driver_is_visitor')(isVisitor)

    if (isVisitor) {
      clearFields(driverFields)
    }
  }

  return (
    <div className={compact ? 'space-y-3' : 'rounded-lg border border-border bg-secondary/30 p-4 space-y-4'}>
      <div className="flex items-center gap-2 text-[11px] font-mono uppercase tracking-widest text-muted-foreground">
        <Car className="size-3.5" />
        Vehicle
      </div>

      <div className="flex items-center justify-between gap-4 rounded-md border border-border bg-secondary/40 px-3 py-2.5">
        <button type="button" onClick={() => handleWithVehicle(!withVehicle)} className="min-w-0 text-left">
          <span className="block text-sm text-foreground">Arriving with a vehicle</span>
          <span className="mt-0.5 block text-[11px] text-muted-foreground">Add the plate and driver details</span>
        </button>
        <Switch
          checked={withVehicle}
          onCheckedChange={handleWithVehicle}
          aria-label="Arriving with a vehicle"
          className="after:-inset-y-3.5"
        />
      </div>

      {withVehicle && (
        <div className={`grid grid-cols-1 sm:grid-cols-2 ${gridGap}`}>
          <div className={`${fieldGap} sm:col-span-2`}>
            <label className={labelClass}>Plate number</label>
            <Input
              type="text"
              placeholder="e.g. ABC 1234"
              value={form.plate_number}
              maxLength={20}
              onChange={(e) => setField('plate_number')(e.target.value.toUpperCase())}
              className={inputClass}
            />
            <p className={errorClass}>{errors.plate_number?.[0] ?? ''}</p>
          </div>

          <div className={`${fieldGap} sm:col-span-2`}>
            <label className={labelClass}>Who is driving?</label>
            <RadioGroup
              value={visitorDrives ? 'visitor' : 'other'}
              onValueChange={(value) => handleDriver(value === 'visitor')}
              className="flex flex-wrap gap-x-6 gap-y-1"
            >
              <div className="flex items-center gap-2 py-2">
                <RadioGroupItem id="driver-visitor" value="visitor" className="size-5" />
                <label htmlFor="driver-visitor" className="cursor-pointer text-sm text-foreground">
                  Me
                </label>
              </div>
              <div className="flex items-center gap-2 py-2">
                <RadioGroupItem id="driver-other" value="other" className="size-5" />
                <label htmlFor="driver-other" className="cursor-pointer text-sm text-foreground">
                  Someone else
                </label>
              </div>
            </RadioGroup>
          </div>

          {!visitorDrives && (
            <>
              <div className={fieldGap}>
                <label className={labelClass}>Driver name</label>
                <Input
                  type="text"
                  placeholder="e.g. Pedro Reyes"
                  value={form.driver_name}
                  onChange={(e) => setField('driver_name')(e.target.value)}
                  className={inputClass}
                />
                <p className={errorClass}>{errors.driver_name?.[0] ?? ''}</p>
              </div>

              <div className={fieldGap}>
                <label className={labelClass}>Driver age</label>
                <Input
                  type="number"
                  inputMode="numeric"
                  min={1}
                  max={120}
                  placeholder="e.g. 42"
                  value={form.driver_age}
                  onChange={(e) => setField('driver_age')(e.target.value.replace(/\D/g, '').slice(0, 3))}
                  className={inputClass}
                />
                <p className={errorClass}>{errors.driver_age?.[0] ?? ''}</p>
              </div>

              <div className={fieldGap}>
                <label className={labelClass}>Driver gender</label>
                <Select value={form.driver_gender} onValueChange={setField('driver_gender')}>
                  <SelectTrigger className={selectClass}>
                    <SelectValue placeholder="Select gender" />
                  </SelectTrigger>
                  <SelectContent>
                    {genders.map((gender) => (
                      <SelectItem key={gender} value={gender}>
                        {gender}
                      </SelectItem>
                    ))}
                  </SelectContent>
                </Select>
                <p className={errorClass}>{errors.driver_gender?.[0] ?? ''}</p>
              </div>
            </>
          )}

          <div className={fieldGap}>
            <label className={labelClass}>Passengers (excluding driver)</label>
            <Input
              type="number"
              inputMode="numeric"
              min={0}
              max={20}
              placeholder="0"
              value={form.passenger_count}
              onChange={(e) => setField('passenger_count')(e.target.value.replace(/\D/g, '').slice(0, 2))}
              className={inputClass}
            />
            <p className={errorClass}>{errors.passenger_count?.[0] ?? ''}</p>
          </div>
        </div>
      )}
    </div>
  )
}

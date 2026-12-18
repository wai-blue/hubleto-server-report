import React from 'react';
import Translator from '@hubleto/react-ui/core/Translator';
import request from '@hubleto/react-ui/core/Request';
import { type FormProps } from '@hubleto/react-ui/components/fc/FormInterfaces';
import Form, { FormMetaContext } from '@hubleto/react-ui/components/fc/Form';
import Input from '@hubleto/react-ui/components/fc/FormComponents/Input';
import { useRecordField } from '@hubleto/react-ui/components/fc/FormRecordStore';
import InputTags from '@hubleto/react-ui/components/fc/Inputs/Tags';
import CalendarTab from '@hubleto/apps/Calendar/Components/FC/CalendarTab';
import FormServerActivity from './FormServerActivity';
import ServerOverview from './ServerOverview';
import TableStackItems from './TableStackItems';
import TableHealthStatuses from './TableHealthStatuses';
import ServerStatusScript from './ServerStatusScript';
import TableActivityReports from './TableActivityReports';
import Modal from '@hubleto/react-ui/components/fc/Modal';
import TableDocuments from '@hubleto/apps/Documents/Components/FC/TableDocuments';

export interface FormServerProps extends FormProps {}

const componentName = 'FormServer'; // must be the same as the exported const
const parentApp = 'Hubleto/App/External/WaiBlue/ServerReport';
const T = new Translator(parentApp + '/Loader', 'Components/' + componentName);

/** TabDefault */
const TabDefault = (props: FormServerProps) => {
  const form = React.useContext(FormMetaContext);
  const TAGS: Array<any> = useRecordField('TAGS', []);

  return <>
    <div className='flex-dyn gap-2 mt-2'>
      <div className='flex-1'>
        <Input>
          <InputTags
            field='TAGS'
            value={TAGS}
            model={parentApp + '/Models/Tag'}
            targetColumn='id_server'
            sourceColumn='id_tag'
            colorColumn='_LOOKUP_COLOR'
            showSelect={false}
            showTagButtons={true}
            editTagsUrl='server-report/tags'
            onChange={(input: any, value: any) => {
              form.changeField(input, value);
            }}
            onNewTag={(title: string) => {
              return { id: -1, name: title, color: '#' + Math.floor(Math.random()*16777215).toString(16).padStart(6, '0') }
            }}
          ></InputTags>
        </Input>
        <Input field='uid' customInputProps={{readonly: true}} />
        <Input field='id_customer' />
        <Input field='name' />
        <Input field='description' />
        <Input field='connection_details' />
        <Input field='note' />
      </div>
      <div className='flex-1'>
        {form.id > 0
          ? <ServerOverview idServer={form.id} />
          : <div className='alert alert-info mb-2'>{T.translate('The overview of the server is shown after the server is saved.')}</div>
        }
      </div>
    </div>
  </>;
}

/** TabDetails: location, documentation and the current application stack, edited inline (the same principle as todos in FormTask) */
const TabDetails = (props: FormServerProps) => {
  const form = React.useContext(FormMetaContext);
  const STACK: Array<any> = useRecordField('STACK', []);

  const changeStackItem = (key: number, values: any) => {
    let newStack = [...STACK];
    newStack[key] = {...newStack[key], ...values};
    form.changeRecord({STACK: newStack});
  };

  return <>
    <div className='flex-dyn gap-2 mt-2'>
      <div className='flex-1'>
        <Input field='id_datacenter' />
        <Input field='room' />
        <Input field='rack' />
        <Input field='rack_position' />
        <Input field='id_provider' />
        <Input field='doc_url_1' />
        <Input field='doc_url_2' />
        <Input field='doc_url_3' />
      </div>
      <div className='flex-1'>
        <div className='card card-info'>
          <div className='card-header'>{T.translate('Current application stack')}</div>
          <div className='card-body btn-list'>
            {STACK.map((item: any, key: number) => {
              return <div className={'btn-list-item flex gap-2 items-start' + (item._toBeDeleted_ ? ' bg-red-100' : '')} key={key}>
                <div className='w-full flex flex-col gap-2 mb-2'>
                  <div className='flex gap-2'>
                    <input
                      className='w-full dark:bg-slate-600'
                      value={item.name ?? ''}
                      placeholder={T.translate('Application')}
                      onChange={(e) => changeStackItem(key, {name: e.currentTarget.value})}
                    />
                    <input
                      className='w-20 dark:bg-slate-600'
                      value={item.version ?? ''}
                      placeholder={T.translate('Version')}
                      onChange={(e) => changeStackItem(key, {version: e.currentTarget.value})}
                    />
                  </div>
                  <textarea
                    className='w-full field-sizing-content dark:bg-slate-600'
                    value={item.note ?? ''}
                    placeholder={T.translate('Note')}
                    onChange={(e) => changeStackItem(key, {note: e.currentTarget.value})}
                  ></textarea>
                </div>
                <div>
                  <button
                    className={'btn ' + (item._toBeDeleted_ ? 'btn-primary' : 'btn-danger')}
                    onClick={() => {
                      if (item.id == undefined) {
                        form.changeRecord({STACK: STACK.filter((stackItem: any, stackKey: number) => stackKey !== key)});
                      } else {
                        changeStackItem(key, {_toBeDeleted_: !item._toBeDeleted_});
                      }
                    }}
                  >
                    <span className='icon'><i className={'fas ' + (item._toBeDeleted_ ? 'fa-times' : 'fa-trash-can')}></i></span>
                  </button>
                </div>
              </div>;
            })}
            <button
              className='btn btn-add-outline mt-2'
              onClick={(e) => {
                e.preventDefault();
                form.changeRecord({STACK: [...STACK, {id_server: form.id, name: '', version: '', note: '', is_current: true}]});
              }}
            >
              <span className='icon'><i className='fas fa-plus'></i></span>
              <span className='text'>{T.translate('Add application')}</span>
            </button>
          </div>
        </div>
      </div>
    </div>
  </>;
}

/** Metrics sent by the server status script, offered when editing thresholds */
const thresholdMetrics = [
  'cpu_percent', 'memory_percent', 'disk_percent', 'load_avg', 'uptime_days', 'ssl_cert_days_left_min',
  'apt_last_update_days', 'apt_last_upgrade_days', 'apt_upgradable', 'apt_upgradable_security', 'tcp_listening', 'tcp_established',
];

/** States of a server (HealthStatus::OVERALL_*) */
const serverStates = (): Array<{value: number, label: string}> => [
  {value: 1, label: T.translate('OK')},
  {value: 2, label: T.translate('Warning')},
  {value: 3, label: T.translate('Critical')},
  {value: 4, label: T.translate('Down')},
  {value: 0, label: T.translate('Unknown')},
];

/** TabThresholds: thresholds of metrics, edited inline (the same principle as todos in FormTask), saved with the server */
const TabThresholds = (props: FormServerProps) => {
  const form = React.useContext(FormMetaContext);
  const THRESHOLDS: Array<any> = useRecordField('THRESHOLDS', []);

  const changeThreshold = (key: number, values: any) => {
    let newThresholds = [...THRESHOLDS];
    newThresholds[key] = {...newThresholds[key], ...values};
    form.changeRecord({THRESHOLDS: newThresholds});
  };

  const renderStateSelect = (key: number, column: string, value: any) => <select
    className='dark:bg-slate-600'
    value={value ?? ''}
    onChange={(e) => changeThreshold(key, {[column]: parseInt(e.currentTarget.value)})}
  >
    {serverStates().map((state) => <option key={state.value} value={state.value}>{state.label}</option>)}
  </select>;

  return <div className='mt-2'>
    <div className='alert alert-info mb-2'>
      {T.translate('When the server status script sends a value below the minimum or above the maximum, the state of the server is raised to the selected state. Empty minimum or maximum = no limit. Thresholds are saved together with the server.')}
    </div>
    <datalist id={props.uid + '_threshold_metrics'}>
      {thresholdMetrics.map((metric) => <option key={metric} value={metric} />)}
    </datalist>
    <div className='btn-list'>
      {THRESHOLDS.map((item: any, key: number) => {
        return <div className={'btn-list-item flex gap-2 items-center flex-wrap' + (item._toBeDeleted_ ? ' bg-red-100' : '')} key={key}>
          <input
            className='w-56 dark:bg-slate-600'
            list={props.uid + '_threshold_metrics'}
            value={item.metric ?? ''}
            placeholder={T.translate('Metric')}
            onChange={(e) => changeThreshold(key, {metric: e.currentTarget.value})}
          />
          <div className='flex gap-1 items-center'>
            <input
              type='number'
              className='w-24 dark:bg-slate-600'
              value={item.min_value ?? ''}
              placeholder={T.translate('Minimum')}
              onChange={(e) => changeThreshold(key, {min_value: e.currentTarget.value === '' ? null : e.currentTarget.value})}
            />
            <span className='text-sm text-gray-500'>{T.translate('below')}:</span>
            {renderStateSelect(key, 'overall_below_min', item.overall_below_min)}
          </div>
          <div className='flex gap-1 items-center'>
            <input
              type='number'
              className='w-24 dark:bg-slate-600'
              value={item.max_value ?? ''}
              placeholder={T.translate('Maximum')}
              onChange={(e) => changeThreshold(key, {max_value: e.currentTarget.value === '' ? null : e.currentTarget.value})}
            />
            <span className='text-sm text-gray-500'>{T.translate('above')}:</span>
            {renderStateSelect(key, 'overall_above_max', item.overall_above_max)}
          </div>
          <button
            className={'btn ml-auto ' + (item._toBeDeleted_ ? 'btn-primary' : 'btn-danger')}
            onClick={() => {
              if (item.id == undefined) {
                form.changeRecord({THRESHOLDS: THRESHOLDS.filter((threshold: any, thresholdKey: number) => thresholdKey !== key)});
              } else {
                changeThreshold(key, {_toBeDeleted_: !item._toBeDeleted_});
              }
            }}
          >
            <span className='icon'><i className={'fas ' + (item._toBeDeleted_ ? 'fa-times' : 'fa-trash-can')}></i></span>
          </button>
        </div>;
      })}
      <button
        className='btn btn-add-outline mt-2'
        onClick={(e) => {
          e.preventDefault();
          form.changeRecord({THRESHOLDS: [...THRESHOLDS, {id_server: form.id, metric: '', min_value: null, max_value: null, overall_below_min: 2, overall_above_max: 3}]});
        }}
      >
        <span className='icon'><i className='fas fa-plus'></i></span>
        <span className='text'>{T.translate('Add threshold')}</span>
      </button>
    </div>
  </div>;
}

/** TabStack: all records of the application stack, including history */
const TabStack = (props: FormServerProps) => {
  const form = React.useContext(FormMetaContext);

  if (form.id <= 0) return <div className='alert alert-info'>{T.translate('Create the server first')}</div>;

  return <>
    <div className='mt-4'>
      <TableStackItems
        tag={'table_server_stack_item'}
        parentForm={form}
        uid={props.uid + '_table_server_stack_item'}
        idServer={form.id}
      />
    </div>
  </>;
}

/** TabHealth */
const TabHealth = (props: FormServerProps) => {
  const form = React.useContext(FormMetaContext);
  if (form.id <= 0) return <div className='alert alert-info'>{T.translate('Create the server first')}</div>;
  return <TableHealthStatuses
    tag={'table_server_health_status'}
    parentForm={form}
    uid={props.uid + '_table_server_health_status'}
    idServer={form.id}
  />;
}

/** TabServerStatusScript: script sending the health status and the application stack of the server via the API, with a guide */
const TabServerStatusScript = (props: FormServerProps) => {
  const form = React.useContext(FormMetaContext);
  const name: string = useRecordField('name', '');
  const serverUid: string = useRecordField('uid', '');
  if (form.id <= 0) return <div className='alert alert-info'>{T.translate('Create the server first')}</div>;
  return <ServerStatusScript uid={props.uid + '_server_status_script'} serverUid={serverUid} serverName={name} />;
}

/** Translated names of months, January first */
const monthNames = (): Array<string> => [
  T.translate('January'), T.translate('February'), T.translate('March'), T.translate('April'),
  T.translate('May'), T.translate('June'), T.translate('July'), T.translate('August'),
  T.translate('September'), T.translate('October'), T.translate('November'), T.translate('December'),
];

/** Modal selecting the year and the month of the monthly overview, which it then generates */
const GenerateMonthlyOverviewModal = (props: {uid: string, idServer: number, onClose: () => void, onGenerated: () => void}) => {
  const now = new Date();
  const previousMonth = new Date(now.getFullYear(), now.getMonth() - 1, 1);
  const [year, setYear] = React.useState<number>(previousMonth.getFullYear());
  const [month, setMonth] = React.useState<number>(previousMonth.getMonth() + 1);
  const [generating, setGenerating] = React.useState<boolean>(false);

  const years: Array<number> = [];
  for (let y = now.getFullYear(); y >= now.getFullYear() - 10; y--) years.push(y);

  const isFuture = year == now.getFullYear() && month > now.getMonth() + 1;

  const generate = () => {
    setGenerating(true);
    request.get('server-report/api/generate-monthly-overview', {idServer: props.idServer, year: year, month: month}, (data: any) => {
      setGenerating(false);
      if (data.status == 'success') props.onGenerated();
      else alert(data.message ?? T.translate('The monthly overview could not be generated.'));
    }, (data: any) => {
      setGenerating(false);
      alert(data?.message ?? T.translate('The monthly overview could not be generated.'));
    });
  };

  return <Modal
    uid={props.uid}
    type='centered'
    title={T.translate('Generate monthly overview')}
    renderHeader={true}
    renderCloseButton={true}
    onClose={() => props.onClose()}
  >
    <div className='flex flex-col gap-2'>
      <div className='flex gap-2 items-center'>
        <label>{T.translate('Year')}</label>
        <select value={year} onChange={(e) => setYear(parseInt(e.currentTarget.value))}>
          {years.map((y) => <option key={y} value={y}>{y}</option>)}
        </select>
        <label>{T.translate('Month')}</label>
        <select value={month} onChange={(e) => setMonth(parseInt(e.currentTarget.value))}>
          {monthNames().map((name, index) => <option key={index} value={index + 1}>{name}</option>)}
        </select>
      </div>
      {isFuture ? <div className='alert alert-warning'>{T.translate('The month is in the future.')}</div> : null}
      <div>
        <button className='btn btn-add' disabled={generating || isFuture} onClick={generate}>
          <span className='icon'><i className='fas fa-file-pdf'></i></span>
          <span className='text'>{generating ? T.translate('Generating...') : T.translate('Generate')}</span>
        </button>
      </div>
    </div>
  </Modal>;
}

/** TabMonthlyOverviews: generating of monthly overviews (PDF) and the list of the generated ones (documents of the server, one per month) */
const TabMonthlyOverviews = (props: FormServerProps) => {
  const form = React.useContext(FormMetaContext);
  const [showModal, setShowModal] = React.useState<boolean>(false);
  const [tableKey, setTableKey] = React.useState<number>(0);

  if (form.id <= 0) return <div className='alert alert-info'>{T.translate('Create the server first')}</div>;

  return <>
    <Input field='id_template' />
    <div className='flex gap-2 flex-wrap my-2'>
      <button className='btn btn-add' onClick={() => setShowModal(true)}>
        <span className='icon'><i className='fas fa-file-pdf'></i></span>
        <span className='text'>{T.translate('Generate monthly overview')}</span>
      </button>
      <a className='btn btn-transparent' href={globalThis.hubleto.config.projectUrl + '/server-report/monthly-overview-template'} target='_blank'>
        <span className='icon'><i className='fas fa-file-code'></i></span>
        <span className='text'>{T.translate('Template of the monthly overview')}</span>
      </a>
    </div>

    <div key={tableKey}>
      <TableDocuments
        tag={'table_server_monthly_overviews'}
        parentForm={form}
        uid={props.uid + '_table_server_monthly_overviews'}
        endpointParams={{linkedModel: parentApp + '/Models/Server', linkedRecordId: form.id}}
        readonly={true}
      />
    </div>

    {showModal ? <GenerateMonthlyOverviewModal
      uid={props.uid + '_generate_monthly_overview'}
      idServer={form.id}
      onClose={() => setShowModal(false)}
      onGenerated={() => {
        setShowModal(false);
        setTableKey(tableKey + 1);
        form.reload();
      }}
    /> : null}
  </>;
}

/** TabCalendar: the same principle as in FormDeal */
const TabCalendar = (props: FormServerProps) => {
  const form = React.useContext(FormMetaContext);
  return <CalendarTab
    loadEventsEndpoint={'calendar/api/get-calendar-events?calendar=server-report&idServer=' + form.id}
    logActivityEndpoint={'server-report/api/log-activity?idServer=' + form.id}
    renderActivityForm={(calendarTab: any) => {
      return <FormServerActivity idServer={form.id} calendarTab={calendarTab}></FormServerActivity>;
    }}
  ></CalendarTab>;
}

/** TabReportedActivities */
const TabReportedActivities = (props: FormServerProps) => {
  const form = React.useContext(FormMetaContext);
  if (form.id <= 0) return <div className='alert alert-info'>{T.translate('Create the server first')}</div>;
  return <TableActivityReports
    tag={'table_server_activity_report'}
    parentForm={form}
    uid={props.uid + '_table_server_activity_report'}
    idServer={form.id}
  />;
}

/** FormServer */
const FormServer = (props: FormServerProps) => {
  return <Form
    componentName={componentName}
    parentApp={parentApp}
    model={parentApp + '/Models/Server'}
    urlSlug='server-report/servers'
    endpointParams={{saveRelations: ['TAGS', 'STACK', 'THRESHOLDS']}}
    title={{fields: ['name'], sub: T.translate('Server')}}
    tabs={{
      default: {title: <b>{T.translate('Server')}</b>, content: () => <TabDefault {...props} />},
      details: {title: T.translate('Details'), content: () => <TabDetails {...props} />},
      calendar: {title: T.translate('Calendar'), content: () => <TabCalendar {...props} />},
      stack: {title: T.translate('Stack'), content: () => <TabStack {...props} />},
      health: {title: T.translate('Health'), content: () => <TabHealth {...props} />},
      thresholds: {title: T.translate('Thresholds'), content: () => <TabThresholds {...props} />},
      reports: {title: T.translate('Reports'), content: () => <TabReportedActivities {...props} />},
      monthlyOverviews: {title: T.translate('Monthly overviews'), content: () => <TabMonthlyOverviews {...props} />},
      serverStatusScript: {title: T.translate('Server status script'), content: () => <TabServerStatusScript {...props} />},
    }}
    {...props}
  ></Form>;
}

export default FormServer;

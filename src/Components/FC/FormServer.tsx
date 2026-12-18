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

export interface FormServerProps extends FormProps {}

const componentName = 'FormServer'; // must be the same as the exported const
const parentApp = 'Hubleto/App/External/WaiBlue/ServerReport';
const T = new Translator(parentApp + '/Loader', 'Components/' + componentName);

/** TabDefault */
const TabDefault = (props: FormServerProps) => {
  const form = React.useContext(FormMetaContext);
  const pdf: string = useRecordField('pdf', '');
  const TAGS: Array<any> = useRecordField('TAGS', []);

  const [generating, setGenerating] = React.useState<boolean>(false);

  const generateReport = () => {
    setGenerating(true);
    request.get('server-report/api/generate-report', {idServer: form.id}, (data: any) => {
      setGenerating(false);
      if (data.status == 'success') form.reload();
      else alert(data.message ?? T.translate('The report could not be generated.'));
    });
  };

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
        {form.id > 0 ? <div className='flex gap-2 flex-wrap mb-2'>
          <button className='btn btn-small btn-transparent' disabled={generating} onClick={generateReport}>
            <span className='icon'><i className='fas fa-file-pdf'></i></span>
            <span className='text'>{generating ? T.translate('Generating...') : T.translate('Generate server report (PDF)')}</span>
          </button>
          {pdf ? <a
            className='btn btn-small btn-transparent'
            target='_blank'
            href={globalThis.hubleto.config.uploadUrl + '/' + pdf}
          >
            <span className='icon'><i className='fas fa-download'></i></span>
            <span className='text'>{T.translate('Open the latest report')}</span>
          </a> : null}
        </div> : null}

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
    urlSlug='server-report'
    endpointParams={{saveRelations: ['TAGS', 'STACK']}}
    title={{fields: ['name'], sub: T.translate('Server')}}
    tabs={{
      default: {title: <b>{T.translate('Server')}</b>, content: () => <TabDefault {...props} />},
      details: {title: T.translate('Details'), content: () => <TabDetails {...props} />},
      calendar: {title: T.translate('Calendar'), content: () => <TabCalendar {...props} />},
      stack: {title: T.translate('Application stack'), content: () => <TabStack {...props} />},
      health: {title: T.translate('Health history'), content: () => <TabHealth {...props} />},
      reports: {title: T.translate('Reported activities'), content: () => <TabReportedActivities {...props} />},
      serverStatusScript: {title: T.translate('Server status script'), content: () => <TabServerStatusScript {...props} />},
    }}
    {...props}
  ></Form>;
}

export default FormServer;

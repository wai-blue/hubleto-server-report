import React, { useState } from 'react';
import Translator from '@hubleto/react-ui/core/Translator';
import request from '@hubleto/react-ui/core/Request';

interface TemplateOptions {
  name: string,
  title: string,
  headerText: string,
  footerText: string,
  accentColor: string,
  sections: Array<string>,
}

export interface MonthlyOverviewTemplateProps {
  uid: string,
  defaultOptions: TemplateOptions,
  templates: Array<{id: number, name: string, notes: string}>,
}

const componentName = 'MonthlyOverviewTemplate'; // must be the same as the exported const
const parentApp = 'Hubleto/App/External/WaiBlue/ServerReport';
const T = new Translator(parentApp + '/Loader', 'Components/' + componentName);

/** Sections of the template which can be left out (OverviewTemplateBuilder::SECTIONS) */
const sectionLabels = (): Array<{key: string, label: string}> => [
  {key: 'server_details', label: T.translate('Server details')},
  {key: 'location', label: T.translate('Location')},
  {key: 'provider', label: T.translate('Hardware provider')},
  {key: 'health', label: T.translate('Last health check in the month')},
  {key: 'health_history', label: T.translate('Health checks in the month')},
  {key: 'stack', label: T.translate('Application stack')},
  {key: 'activities', label: T.translate('Activities performed in the month')},
];

/**
 * Template builder of the monthly server overview: collects options and creates a template in the Documents app
 * (used for "server-monthly-overview") via `server-report/api/create-monthly-overview-template`.
 * The newest template is used for generating monthly overviews.
 */
export const MonthlyOverviewTemplate = (props: MonthlyOverviewTemplateProps) => {
  const [options, setOptions] = useState<TemplateOptions>(props.defaultOptions);
  const [templates, setTemplates] = useState(props.templates ?? []);
  const [creating, setCreating] = useState(false);

  const projectUrl = globalThis.hubleto.config.projectUrl;

  const change = (values: Partial<TemplateOptions>) => setOptions({...options, ...values});

  const toggleSection = (key: string) => change({
    sections: options.sections.includes(key) ? options.sections.filter((s) => s != key) : [...options.sections, key],
  });

  const create = () => {
    setCreating(true);
    request.post(
      'server-report/api/create-monthly-overview-template',
      {options: options},
      {},
      (data: any) => {
        setCreating(false);
        setTemplates([{...data.template, notes: ''}, ...templates]);
      },
      (data: any) => {
        setCreating(false);
        globalThis.hubleto.showDialogDanger(data?.message ?? T.translate('The template could not be created.'));
      }
    );
  };

  return <div className='flex-dyn gap-4 mt-2'>
    <div className='flex-1 card'>
      <div className='card-header'>{T.translate('Create a template')}</div>
      <div className='card-body flex flex-col gap-2'>
        <div className='alert alert-info'>
          {T.translate('The template is created in the Documents app (used for "server-monthly-overview"). Monthly overviews are generated from the newest such template. You can edit the created template further in the Documents app.')}
        </div>

        <label>{T.translate('Name of the template')}</label>
        <input type='text' value={options.name} onChange={(e) => change({name: e.currentTarget.value})} />

        <label>{T.translate('Title in the PDF')}</label>
        <input type='text' value={options.title} onChange={(e) => change({title: e.currentTarget.value})} />

        <label>{T.translate('Header text, e.g. name and address of your company')}</label>
        <textarea className='field-sizing-content' value={options.headerText} onChange={(e) => change({headerText: e.currentTarget.value})}></textarea>

        <label>{T.translate('Footer text, e.g. contact for support')}</label>
        <textarea className='field-sizing-content' value={options.footerText} onChange={(e) => change({footerText: e.currentTarget.value})}></textarea>

        <label>{T.translate('Color of titles and lines')}</label>
        <div className='flex gap-2 items-center'>
          <input type='color' value={options.accentColor} onChange={(e) => change({accentColor: e.currentTarget.value})} />
          <span className='text-gray-500'>{options.accentColor}</span>
        </div>

        <label>{T.translate('Sections')}</label>
        <table className='table-default dense'>
          <tbody>
            {sectionLabels().map((section) => <tr>
              <td><input type='checkbox' id={section.key} checked={options.sections.includes(section.key)} onChange={() => toggleSection(section.key)} /></td>
              <td><label htmlFor={section.key}> {section.label} </label></td>
            </tr>)}
          </tbody>
        </table>

        <div>
          <button className='btn btn-add' disabled={creating} onClick={create}>
            <span className='icon'><i className='fas fa-file-code'></i></span>
            <span className='text'>{creating ? T.translate('Creating...') : T.translate('Create template')}</span>
          </button>
        </div>
      </div>
    </div>

    <div className='flex-1 card'>
      <div className='card-header'>{T.translate('Templates of the monthly overview')}</div>
      <div className='card-body'>
        {templates.length == 0
          ? <div className='alert alert-warning'>{T.translate('There is no template yet. Without it, a template with the default options is created when the first monthly overview is generated.')}</div>
          : <table className='table-default dense'>
            <tbody>
              {templates.map((template, index) => <tr key={template.id}>
                <td>
                  <a href={projectUrl + '/documents/templates/' + template.id} target='_blank'>{template.name}</a>
                </td>
              </tr>)}
            </tbody>
          </table>
        }
      </div>
    </div>
  </div>;
}

export default MonthlyOverviewTemplate;
